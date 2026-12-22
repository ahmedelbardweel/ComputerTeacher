<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RefundController extends Controller
{
    public const STATES = ['pending' => 'قيد المراجعة', 'approved' => 'بانتظار تأكيد البوابة', 'rejected' => 'مرفوض', 'completed' => 'تم الاسترداد'];

    public function index(Request $request): View
    {
        $request->validate(['status' => 'nullable|in:pending,approved,rejected,completed', 'mode' => 'nullable|in:live,test']);
        $refunds = DB::table('refund_requests as r')->join('invoices as i', 'i.id', '=', 'r.invoice_id')
            ->when($request->filled('status'), fn ($q) => $q->where('r.status', $request->input('status')))
            ->when($request->filled('mode'), fn ($q) => $q->where('i.mode', $request->input('mode')))
            ->select('r.*', 'i.number', 'i.buyer', 'i.amount', 'i.plan_name', 'i.mode', 'i.gateway')
            ->orderByDesc('r.id')->paginate(15)->withQueryString();

        return view('billing.refunds', compact('refunds'));
    }

    public function store(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($invoice->user_id === $request->user()->id, 404);
        $data = $request->validate(['reason' => 'required|string|min:5|max:1500'], ['reason.*' => 'اكتب سبب الطلب من 5 إلى 1500 حرف.']);
        $created = DB::transaction(function () use ($invoice, $data): bool {
            $bill = Invoice::lockForUpdate()->findOrFail($invoice->id);
            abort_unless($bill->status === 'paid' && $bill->amount > 0 && $bill->provider_id, 409);

            return (bool) DB::table('refund_requests')->insertOrIgnore(['invoice_id' => $bill->id, 'reason' => $data['reason'], 'created_at' => now(), 'updated_at' => now()]);
        });

        return $created ? back()->with('success', 'تم تقديم طلب الاسترداد.') : back()->withErrors(['reason' => 'سبق تقديم طلب لهذه الفاتورة.']);
    }

    public function review(Request $request, int $refund): RedirectResponse
    {
        $data = $request->validate(['status' => 'required|in:approved,rejected', 'response' => 'required|string|max:1000'], ['response.*' => 'اكتب نتيجة المراجعة للمعلم.']);
        DB::transaction(function () use ($request, $refund, $data): void {
            $id = DB::table('refund_requests')->where('id', $refund)->value('invoice_id');
            $bill = Invoice::lockForUpdate()->findOrFail($id);
            abort_unless($bill->status === 'paid', 409);
            $updated = DB::table('refund_requests')->where('id', $refund)->where('status', 'pending')->update($data + ['reviewer_id' => $request->user()->id, 'updated_at' => now()]);
            abort_unless($updated, 409);
            DB::table('account_events')->insert(['actor_id' => $request->user()->id, 'user_id' => $bill->user_id, 'action' => ($data['status'] === 'approved' ? 'قبول' : 'رفض').' طلب استرداد '.$bill->number]);
        });

        return back()->with('success', 'حُفظ القرار. لا يتغيّر السداد إلا بتأكيد بوابة الدفع.');
    }
}
