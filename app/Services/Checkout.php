<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Checkout
{
    public function __construct(private PaymentGateways $gateway) {}

    public function order(User $teacher, Plan $plan, int $revision): Invoice
    {
        return DB::transaction(function () use ($teacher, $plan, $revision): Invoice {
            User::lockForUpdate()->findOrFail($teacher->id);
            $plan = Plan::lockForUpdate()->findOrFail($plan->id);
            $plan->load(['offerings.course.grade.stage', 'offerings.term.academicYear']);
            if (! $plan->available() || $plan->revision !== $revision) {
                throw ValidationException::withMessages(['plan' => 'تغيّرت الباقة أو انتهى فصلها. راجع تفاصيلها قبل المتابعة.']);
            }
            $mode = $this->gateway->mode();
            $bills = Invoice::where('user_id', $teacher->id)->where('mode', $mode);
            (clone $bills)->where('status', 'pending')->whereNull('provider_id')->where('pay_before', '<=', now())->update(['status' => 'expired']);
            $pending = (clone $bills)->where('status', 'pending')
                ->where(fn ($query) => $query->where('plan_id', $plan->id)
                    ->orWhereHas('offerings', fn ($q) => $q->whereKey($plan->offerings->modelKeys())))->first();
            if ($pending) {
                if ($pending->plan_id === $plan->id) {
                    return $pending;
                }
                throw ValidationException::withMessages(['plan' => 'أحد هذه المقررات ضمن طلب معلق. راجع فواتيرك أولًا.']);
            }
            $access = $teacher->activeCourseAccess();
            if ($plan->offerings->every(fn ($item) => $access->get($item->course_id)?->contains($item->term_id)) ||
                (clone $bills)->where('plan_id', $plan->id)->where('status', 'paid')->whereHas('subscription', fn ($s) => $s->where('ends_on', '>=', today()->toDateString()))->exists()) {
                throw ValidationException::withMessages(['plan' => 'الباقة مفعّلة بالفعل أو لديك اشتراك قائم فيها.']);
            }
            $bill = new Invoice;
            $bill->forceFill([
                'number' => (string) Str::ulid(), 'user_id' => $teacher->id, 'buyer' => $teacher->name,
                'plan_id' => $plan->id, 'plan_name' => $plan->name, 'amount' => $plan->amount, 'currency' => 'SAR',
                'device_limit' => $plan->device_limit,
                'status' => 'pending', 'gateway' => 'unselected', 'mode' => $mode, 'valid_until' => $plan->validUntil(),
                'pay_before' => now()->addMinutes(30)->min(today()->endOfDay()),
            ])->save();
            foreach ($plan->offerings as $item) {
                $bill->offerings()->attach($item->id, ['label' => $item->label()]);
            }

            return $bill;
        });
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
            if (! $bill->plan->is_active || ! $bill->offerings()->with(['course.grade.stage', 'term.academicYear'])->get()->every(fn ($item) => $item->available())) {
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
            } elseif ($bill->status === 'pending' && $status === 'paid') {
                $bill->forceFill(['status' => 'paid', 'paid_at' => now()])->save();
                $subscription = new Subscription;
                $subscription->invoice_id = $bill->id;
                $subscription->device_limit = $bill->device_limit;
                $subscription->starts_on = $bill->created_at->toDateString();
                $subscription->ends_on = $bill->valid_until;
                $subscription->save();
            } elseif ($bill->status === 'pending' && in_array($status, ['canceled', 'expired'], true)) {
                $bill->forceFill(['status' => $status])->save();
            }

            return $bill;
        });
    }
}
