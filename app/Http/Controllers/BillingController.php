<?php

namespace App\Http\Controllers;

use App\Models\CourseOffering;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Checkout;
use App\Services\PaymentGateways;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(Request $request, PaymentGateways $gateway): View
    {
        $request->validate([
            'status' => ['nullable', 'string', Rule::in(array_keys(Invoice::STATUSES))],
            'gateway' => ['nullable', 'string', Rule::in(array_keys(PaymentGateways::LABELS))],
            'mode' => ['sometimes', 'string', 'in:test,live'],
            'q' => 'nullable|string|max:100',
        ]);
        $teacher = $request->user()->can('teacher');
        $settings = $gateway->settings();
        $currentMode = $gateway->mode($settings);
        $mode = $request->input('mode', $currentMode);
        $base = Invoice::where('mode', $mode)->when($teacher, fn ($query) => $query->where('user_id', $request->user()->id));
        (clone $base)->where('status', 'pending')->whereNull('provider_id')->where('pay_before', '<=', now())->update(['status' => 'expired']);
        $total = (clone $base)->where('status', 'paid')->sum('amount');
        $pending = (clone $base)->where('status', 'pending')->count();
        $active = (clone $base)->where('status', 'paid')->whereHas('subscription', fn ($query) => $query->current())->count();
        if ($request->filled('q')) {
            $term = '%'.$request->input('q').'%';
            $base->where(fn ($query) => $query->where('number', 'like', $term)->orWhere('buyer', 'like', $term)->orWhere('plan_name', 'like', $term));
        }
        if ($request->filled('status')) {
            $base->where('status', $request->input('status'));
        }
        if ($request->filled('gateway')) {
            $base->where('gateway', $request->input('gateway'));
        }
        $invoices = $base->with('subscription')->latest('id')->paginate(15)->withQueryString();
        $available = $gateway->available($settings);

        return view('billing.index', compact('total', 'pending', 'active', 'invoices', 'teacher', 'available', 'mode', 'currentMode'));
    }

    public function order(Request $request, Plan $plan, Checkout $checkout): RedirectResponse
    {
        $request->validate(['revision' => 'required|integer', 'coupon' => 'nullable|string|max:40', 'kind' => 'sometimes|string|in:plan,trial']);
        $invoice = $checkout->order($request->user(), $plan, $request->integer('revision'), $request->input('coupon'), $request->input('kind', 'plan'));

        return to_route('billing.show', $invoice);
    }

    public function extend(Request $request, Invoice $invoice, Checkout $checkout): RedirectResponse
    {
        abort_unless($invoice->user_id === $request->user()->id, 404);
        $data = $request->validate(['kind' => 'required|in:renewal,addon', 'revision' => 'required|integer', 'offering' => 'required_if:kind,addon|nullable|integer', 'coupon' => 'nullable|string|max:40']);
        $next = $checkout->order($request->user(), $invoice->plan, $request->integer('revision'), $request->input('coupon'), $data['kind'], $invoice->id, $request->integer('offering') ?: null);

        return to_route('billing.show', $next);
    }

    public function show(Request $request, Invoice $invoice, PaymentGateways $gateway, Checkout $checkout): View
    {
        abort_unless($request->user()->can('view-invoice', $invoice), 403);
        if ($invoice->status === 'pending' && ! $invoice->provider_id && $invoice->pay_before->isPast()) {
            $invoice = $checkout->refresh($invoice);
        }
        $invoice->load(['offerings', 'subscription', 'addons.offerings', 'plan.offerings.term.academicYear', 'plan.offerings.course.grade.stage']);

        $settings = $gateway->settings();

        $canExtend = $request->user()->can('teacher') && $invoice->status === 'paid' && $invoice->mode === $gateway->mode($settings) && $invoice->subscription?->state() === 'نشط';
        $extras = collect();
        if ($canExtend && $invoice->kind !== 'trial') {
            $access = $request->user()->activeCourseAccess();
            $extras = CourseOffering::with(['course.grade.stage', 'term.academicYear'])->whereNotNull('addon_amount')->get()
                ->filter(fn ($item) => $item->available() && $item->term->ends_on >= $invoice->subscription->ends_on && ! $access->get($item->course_id)?->contains($item->term_id));
        }
        $renewable = $canExtend && $invoice->plan->available() && $invoice->plan->offerings->min('term.ends_on') > $invoice->subscription->ends_on
            && ! Invoice::where('user_id', $invoice->user_id)->where('mode', $invoice->mode)->where('plan_id', $invoice->plan_id)->where('status', 'paid')->whereHas('subscription', fn ($s) => $s->where('ends_on', '>', $invoice->subscription->ends_on))->exists();

        return view('billing.invoice', ['extras' => $extras, 'renewable' => $renewable, 'refund' => DB::table('refund_requests')->where('invoice_id', $invoice->id)->first(), 'invoice' => $invoice, 'available' => $invoice->mode === $gateway->mode($settings) ? $gateway->available($settings) : []]);
    }

    public function toggle(Request $request, Subscription $subscription): RedirectResponse
    {
        $request->validate(['suspend' => 'required|boolean']);
        DB::transaction(function () use ($request, $subscription): void {
            $bill = Invoice::lockForUpdate()->findOrFail($subscription->invoice_id);
            abort_unless($bill->status === 'paid', 409);
            $row = Subscription::lockForUpdate()->findOrFail($subscription->id);
            $row->suspended_at = $request->boolean('suspend') ? now() : null;
            $row->save();
            DB::table('account_events')->insert([
                'actor_id' => $request->user()->id, 'user_id' => $bill->user_id,
                'action' => ($row->suspended_at ? 'إيقاف' : 'استئناف').' اشتراك الفاتورة '.$bill->number,
            ]);
        });

        return back()->with('success', 'تم تحديث حالة الاشتراك دون تغيير المبالغ.');
    }

    public function cancel(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($request->user()->can('view-invoice', $invoice), 403);
        $updated = Invoice::whereKey($invoice->id)->where('status', 'pending')->whereNull('provider_id')->update(['status' => 'canceled']);

        return $updated ? back()->with('success', 'تم إلغاء الطلب.') : back()->withErrors(['payment' => 'تعذّر الإلغاء. تحقّق من حالة الدفع.']);
    }
}
