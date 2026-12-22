<?php

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Moyasar implements PaymentGateway
{
    public function __construct(#[\SensitiveParameter] private string $secret) {}

    public function create(Invoice $invoice): array
    {
        $base = rtrim(config('app.url'), '/');
        $payload = [
            'amount' => $invoice->amount, 'currency' => $invoice->currency,
            'description' => 'اشتراك '.$invoice->plan_name.' - '.$invoice->number,
            'expired_at' => $invoice->pay_before->toIso8601String(),
            'success_url' => $base.route('billing.return', $invoice, false),
            'back_url' => $base.route('billing.show', $invoice, false),
        ];
        if (str_starts_with($base, 'https://')) {
            $payload['callback_url'] = $base.route('billing.callback', ['moyasar', $invoice->number], false);
        }
        $data = $this->send($invoice, $payload);
        $url = $data['url'] ?? '';
        if (! is_string($data['id'] ?? null) || ! Str::isUuid($data['id']) || ! is_string($url) || ! preg_match('~^https?://checkout\.moyasar\.com/~i', $url)) {
            throw ValidationException::withMessages(['payment' => 'تعذّر التحقق من رابط بوابة الدفع.']);
        }
        $url = preg_replace('~^http://~i', 'https://', $url);

        return ['provider_id' => $data['id'], 'checkout_url' => $url];
    }

    public function verify(Invoice $invoice): string
    {
        $data = $this->send($invoice);
        if (($data['id'] ?? null) !== $invoice->provider_id || ! is_string($data['status'] ?? null)) {
            throw ValidationException::withMessages(['payment' => 'مرجع الدفع غير مطابق.']);
        }

        return $data['status'] === 'failed' ? 'canceled' : $data['status'];
    }

    private function send(Invoice $invoice, ?array $payload = null): array
    {
        $client = Http::baseUrl('https://api.moyasar.com/v1')->withBasicAuth($this->secret, '')
            ->acceptJson()->asJson()->withoutRedirecting()->timeout(12)->connectTimeout(4);
        try {
            $response = $payload ? $client->post('invoices', $payload) : $client->get('invoices/'.$invoice->provider_id);
        } catch (ConnectionException) {
            throw ValidationException::withMessages(['payment' => 'تعذر الاتصال ببوابة الدفع. أعد المحاولة من فواتيري.']);
        }
        if (! $response->successful()) {
            throw ValidationException::withMessages(['payment' => 'لم تستجب بوابة الدفع كما هو متوقع. أعد المحاولة لاحقًا.']);
        }
        $data = $response->json();
        if (! is_array($data) || ($data['currency'] ?? null) !== $invoice->currency || ($data['amount'] ?? null) !== $invoice->amount) {
            throw ValidationException::withMessages(['payment' => 'تعذر مطابقة المبلغ أو العملة. تواصل مع الإدارة.']);
        }

        return $data;
    }
}
