<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\Checkout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function pay(Request $request, Invoice $invoice, Checkout $checkout): RedirectResponse
    {
        abort_unless($request->user()->can('view-invoice', $invoice), 403);
        $input = $request->validate(['gateway' => 'required|string|in:tap,moyasar']);
        $url = $checkout->paymentLink($invoice, $input['gateway']);

        return $url ? redirect()->away($url) : to_route('billing.show', $invoice);
    }

    public function verify(Request $request, Invoice $invoice, Checkout $checkout): RedirectResponse
    {
        abort_unless($request->user()->can('view-invoice', $invoice), 403);
        if ($request->has('tap_id') && ($invoice->gateway !== 'tap' || $invoice->provider_id !== $request->input('tap_id'))) {
            return to_route('billing.show', $invoice)->withErrors(['payment' => 'مرجع عملية تاب لا يطابق الفاتورة.']);
        }
        try {
            $invoice = $checkout->refresh($invoice);
        } catch (ValidationException $error) {
            return to_route('billing.show', $invoice)->withErrors($error->errors());
        }

        return to_route('billing.show', $invoice)->with('success', 'حالة الفاتورة الحالية: '.$invoice->statusLabel());
    }

    public function callback(Request $request, string $gateway, Invoice $invoice, Checkout $checkout): Response
    {
        abort_unless($invoice->gateway === $gateway && $invoice->provider_id && $invoice->provider_id === $request->input('id'), 404);
        try {
            $checkout->refresh($invoice);
        } catch (ValidationException) {
            return response('Verification unavailable', 503);
        }

        return response()->noContent();
    }
}
