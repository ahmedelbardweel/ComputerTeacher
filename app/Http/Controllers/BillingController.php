<?php

namespace App\Http\Controllers;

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
        $request->validate(['revision' => 'required|integer']);
        $invoice = $checkout->order($request->user(), $plan, $request->integer('revision'));

        return to_route('billing.show', $invoice);
    }

    public function show(Request $request, Invoice $invoice, PaymentGateways $gateway, Checkout $checkout): View
    {
        abort_unless($request->user()->can('view-invoice', $invoice), 403);
        if ($invoice->status === 'pending' && ! $invoice->provider_id && $invoice->pay_before->isPast()) {
            $invoice = $checkout->refresh($invoice);
        }
        $invoice->load(['offerings', 'subscription']);

        $settings = $gateway->settings();

        return view('billing.invoice', ['invoice' => $invoice, 'available' => $invoice->mode === $gateway->mode($settings) ? $gateway->available($settings) : []]);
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
