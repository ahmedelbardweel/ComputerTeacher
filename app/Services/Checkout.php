<?php

namespace App\Services;

use App\Models\CourseOffering;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Checkout
{
    public function __construct(private PaymentGateways $gateway, private SubscriptionPricing $pricing, private DeliveryAlerts $alerts) {}

    public function order(User $teacher, Plan $plan, int $revision, ?string $coupon = null, string $kind = 'plan', ?int $parentId = null, ?int $offeringId = null): Invoice
    {
        return DB::transaction(function () use ($teacher, $plan, $revision, $coupon, $kind, $parentId, $offeringId): Invoice {
            User::lockForUpdate()->findOrFail($teacher->id);
            $plan = Plan::lockForUpdate()->findOrFail($plan->id);
            $plan->load(['offerings.course.grade.stage', 'offerings.term.academicYear']);
            $mode = $kind === 'trial' ? $teacher->accessMode() : $this->gateway->mode();
            $today = today()->toDateString();
            $start = $today;
            $items = $plan->offerings;
            $amount = $plan->amount;
            $limit = $plan->device_limit;
            $days = $plan->days;
            if ((! $plan->available() && $kind !== 'addon') || $plan->revision !== $revision) {
                throw ValidationException::withMessages(['plan' => 'تغيّرت الباقة أو انتهى فصلها. راجع تفاصيلها قبل المتابعة.']);
            }
            $bills = Invoice::where('user_id', $teacher->id)->where('mode', $mode);
            $access = $teacher->activeCourseAccess();
            if (in_array($kind, ['renewal', 'addon'], true)) {
                $parent = (clone $bills)->where('status', 'paid')->where('plan_id', $plan->id)
                    ->whereHas('subscription', fn ($s) => $s->current())->lockForUpdate()->findOrFail($parentId);
                $current = $parent->subscription;
                if ($kind === 'renewal') {
                    if ((clone $bills)->where('plan_id', $plan->id)->where('status', 'paid')
                        ->whereHas('subscription', fn ($s) => $s->where('ends_on', '>', $current->ends_on))->exists()) {
                        throw ValidationException::withMessages(['plan' => 'لديك تجديد مسدد لهذه الباقة.']);
                    }
                    $start = CarbonImmutable::parse($current->ends_on)->addDay()->toDateString();
                } else {
                    $item = CourseOffering::with(['term.academicYear', 'course.grade.stage'])->lockForUpdate()->findOrFail($offeringId);
                    if ($parent->kind === 'trial' || ! $item->addon_amount || ! $item->available() || $item->term->ends_on < $current->ends_on
                        || $access->get($item->course_id)?->contains($item->term_id)) {
                        throw ValidationException::withMessages(['offering' => 'المقرر مفعّل أو لا يمكن إضافته حتى نهاية الاشتراك.']);
                    }
                    $items = new Collection([$item]);
                    $amount = $item->addon_amount;
                    $limit = $current->device_limit;
                }
            } elseif ($kind === 'trial') {
                if (! $plan->trial_days || Invoice::where('user_id', $teacher->id)->where('plan_id', $plan->id)->where('kind', 'trial')->exists()) {
                    throw ValidationException::withMessages(['plan' => 'التجربة المجانية غير متاحة أو سبق استخدامها.']);
                }
                $days = $plan->trial_days;
                $amount = 0;
            }
            $end = $kind === 'addon' ? $current->ends_on : min(CarbonImmutable::parse($start)->addDays($days - 1)->toDateString(), $items->min('term.ends_on'));
            if ($end < $start) {
                throw ValidationException::withMessages(['plan' => 'لا توجد أيام متاحة للتجديد قبل نهاية الفصل.']);
            }
            (clone $bills)->where('status', 'pending')->whereNull('provider_id')->where('pay_before', '<=', now())->update(['status' => 'expired']);
            $pending = (clone $bills)->where('status', 'pending')
                ->where(fn ($q) => $q->whereHas('offerings', fn ($q) => $q->whereKey($items->modelKeys()))
                    ->when($kind !== 'addon', fn ($q) => $q->orWhere(fn ($q) => $q->where('plan_id', $plan->id)->where('kind', '!=', 'addon'))))->first();
            if ($pending) {
                if ($pending->plan_id === $plan->id && $pending->kind === $kind && $pending->parent_invoice_id === $parentId
                    && (! $coupon || ($pending->pricing['code'] ?? null) === strtoupper($coupon))) {
                    return $pending;
                }
                throw ValidationException::withMessages(['plan' => 'لديك طلب معلّق. راجع فواتيرك وألغِ الطلب السابق قبل تغيير الكوبون أو الباقة.']);
            }
            if (in_array($kind, ['plan', 'trial'], true) && (
                ($items->every(fn ($item) => $access->get($item->course_id)?->contains($item->term_id))
                    && ! app(TeacherServices::class)->addsBenefits($teacher, $plan->id))
                || (clone $bills)->where('plan_id', $plan->id)->where('status', 'paid')->whereHas('subscription', fn ($s) => $s->where('ends_on', '>=', $today))->exists())) {
                throw ValidationException::withMessages(['plan' => 'الباقة مفعّلة بالفعل. يمكنك التجديد من الفاتورة.']);
            }
            $pricing = $this->pricing->quote($amount, $plan->id, $mode, $coupon, true, $kind !== 'addon');
            $bill = new Invoice;
            $bill->forceFill([
                'number' => (string) Str::ulid(), 'user_id' => $teacher->id, 'buyer' => $teacher->name,
                'plan_id' => $plan->id, 'plan_name' => $plan->name, 'amount' => $pricing['total'], 'currency' => 'SAR',
                'kind' => $kind, 'parent_invoice_id' => $parentId, 'valid_from' => $start, 'valid_until' => $end,
                'device_limit' => $limit, 'pricing' => $pricing, 'promotion_id' => $pricing['promotion_id'],
                'status' => 'pending', 'gateway' => $kind === 'trial' ? 'trial' : 'unselected', 'mode' => $mode,
                'pay_before' => now()->addMinutes(30)->min(today()->endOfDay()),
            ])->save();
            foreach ($items as $item) {
                $bill->offerings()->attach($item->id, ['label' => $item->label()]);
            }
            if ($kind === 'trial') {
                $this->settle($bill);
            }

            return $bill;
        });
    }

    private function settle(Invoice $bill): void
    {
        $bill->forceFill(['status' => 'paid', 'paid_at' => now()])->save();
        if ($bill->kind !== 'addon') {
            $subscription = new Subscription;
            $subscription->invoice_id = $bill->id;
            $subscription->device_limit = $bill->device_limit;
            $subscription->starts_on = $bill->valid_from ?? $bill->created_at->toDateString();
            $subscription->ends_on = $bill->valid_until;
            $subscription->save();
        }
        $this->alerts->queueInvoice($bill);
    }

    public function paymentLink(Invoice $invoice, string $gateway): ?string
    {
        return DB::transaction(function () use ($invoice, $gateway): ?string {
            $bill = Invoice::lockForUpdate()->findOrFail($invoice->id);
            if ($bill->status !== 'pending') {
                return null;
            }
            if ($bill->provider_id) {
                if ($bill->gateway !== $gateway) {
                    throw ValidationException::withMessages(['payment' => 'بدأ الدفع عبر بوابة أخرى. تابع من الفاتورة نفسها.']);
                }
                $this->gateway->forInvoice($bill);
                if ($this->refresh($bill)->status !== 'pending' || $bill->pay_before->isPast()) {
                    return null;
                }

                return $bill->checkout_url;
            }
            if ($bill->pay_before->isPast()) {
                $bill->forceFill(['status' => 'expired'])->save();

                return null;
            }
            if ($bill->kind === 'addon' && ! $bill->parent()->where('status', 'paid')->whereHas('subscription', fn ($s) => $s->current())->exists()) {
                throw ValidationException::withMessages(['payment' => 'الاشتراك الأصلي غير نشط.']);
            }
            if (($bill->kind !== 'addon' && ! $bill->plan->is_active) || ! $bill->offerings()->with(['course.grade.stage', 'term.academicYear'])->get()->every(fn ($item) => $item->available())) {
                throw ValidationException::withMessages(['payment' => 'الباقة أو المقرر غير متاح حاليًا.']);
            }
            $bill->gateway = $gateway;
            $bill->forceFill($this->gateway->forInvoice($bill)->create($bill))->save();

            return $bill->checkout_url;
        });
    }

    public function refresh(Invoice $invoice): Invoice
    {
        if (! $invoice->provider_id) {
            if ($invoice->pay_before->isPast()) {
                Invoice::whereKey($invoice->id)->whereNull('provider_id')->where('status', 'pending')->update(['status' => 'expired']);
            }

            return $invoice->refresh();
        }

        $status = $this->gateway->forInvoice($invoice, verifyOnly: true)->verify($invoice);

        return DB::transaction(function () use ($invoice, $status): Invoice {
            $bill = Invoice::lockForUpdate()->findOrFail($invoice->id);
            if (in_array($status, ['refunded', 'voided'], true) && in_array($bill->status, ['pending', 'paid'], true)) {
                $bill->forceFill(['status' => 'refunded'])->save();
                $bill->subscription()->update(['suspended_at' => now()]);
                DB::table('refund_requests')->where('invoice_id', $bill->id)->update(['status' => 'completed', 'updated_at' => now()]);
            } elseif ($bill->status === 'pending' && $status === 'paid') {
                $this->settle($bill);
            } elseif ($bill->status === 'pending' && in_array($status, ['canceled', 'expired'], true)) {
                $bill->forceFill(['status' => $status])->save();
            }

            return $bill;
        });
    }
}
