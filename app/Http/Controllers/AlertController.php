<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\AlertSender;
use App\Services\DeliveryAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AlertController extends Controller
{
    public function index(DeliveryAlerts $alerts): View
    {
        $rows = DB::table('invoice_mail as m')->join('invoices as i', 'i.id', '=', 'm.invoice_id')
            ->select('m.*', 'i.number', 'i.buyer')->latest('m.updated_at')->paginate(15);

        return view('messages.alerts', ['rows' => $rows, 'automatic' => $alerts->automatic()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(['automatic' => 'required|boolean']);
        DB::table('billing_preferences')->upsert([['id' => 1, 'auto_email' => $request->boolean('automatic')]], ['id'], ['auto_email']);

        return back()->with('success', 'حُفظت إعدادات إرسال الفواتير.');
    }

    public function send(Request $request, Invoice $invoice, AlertSender $sender): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->can('manage-billing') || ($user->can('teacher') && $invoice->user_id === $user->id), 403);
        abort_unless($invoice->status === 'paid' && $invoice->mode === 'live' && $invoice->amount > 0, 409);
        $status = $sender->send($invoice);

        return $status === 'sent' ? back()->with('success', 'قبلت خدمة البريد إرسال نسخة للمعلم.') : back()->withErrors(['email' => AlertSender::LABELS[$status]]);
    }
}
