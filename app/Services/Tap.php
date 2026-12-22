<?php

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class Tap implements PaymentGateway
{
    public function __construct(#[\SensitiveParameter] private string $secret, private ?string $merchantId) {}

    public function create(Invoice $invoice): array
    {
        $base = rtrim(config('app.url'), '/');
        $payload = [
            'amount' => $invoice->amount / 100,
            'currency' => $invoice->currency,
            'customer_initiated' => true,
            'threeDSecure' => true,
            'save_card' => false,
            'description' => 'Subscription '.$invoice->number,
            'reference' => ['order' => $invoice->number, 'transaction' => $invoice->number, 'idempotent' => $invoice->number],
            'receipt' => ['email' => false, 'sms' => false],
            'customer' => ['first_name' => $invoice->buyer, 'email' => $invoice->user->email],
            'source' => ['id' => 'src_all'],
            'redirect' => ['url' => $base.route('billing.return', $invoice, false)],
        ];
        if ($this->merchantId) {
            $payload['merchant'] = ['id' => $this->merchantId];
        }
        if (str_starts_with($base, 'https://')) {
            $payload['post'] = ['url' => $base.route('billing.callback', ['tap', $invoice->number], false)];
        }
        $data = $this->send($invoice, $payload);
        $url = data_get($data, 'transaction.url');
        if (! is_string($url) || ! preg_match('~^https://(?:[a-z0-9-]+\.)*(?:tap\.company|gosell\.io)/~i', $url)
            || ($data['status'] ?? null) !== 'INITIATED') {
            throw ValidationException::withMessages(['payment' => 'تعذر الحصول على رابط دفع صالح من تاب.']);
        }

        return ['provider_id' => $data['id'], 'checkout_url' => $url];
    }

    public function verify(Invoice $invoice): string
    {
        $data = $this->send($invoice);

        return match ($data['status'] ?? null) {
            'CAPTURED' => 'paid',
            'CANCELLED','DECLINED','RESTRICTED','FAILED','ABANDONED','VOID' => 'canceled',
            'TIMEDOUT' => 'expired',
            'REFUNDED' => 'refunded',
            default => 'pending',
        };
    }

    private function send(Invoice $invoice, ?array $payload = null): array
    {
        $client = Http::baseUrl('https://api.tap.company/v2')->withToken($this->secret)
            ->withHeaders(['lang_code' => 'ar'])->acceptJson()->asJson()->withoutRedirecting()->timeout(12)->connectTimeout(4);
        try {
            $response = $payload ? $client->post('charges/', $payload) : $client->get('charges/'.$invoice->provider_id);
        } catch (ConnectionException) {
            throw ValidationException::withMessages(['payment' => 'تعذر الاتصال بتاب. أعد المحاولة من فواتيري.']);
        }
        if (! $response->successful()) {
            throw ValidationException::withMessages(['payment' => 'تعذّر تنفيذ الطلب لدى تاب. أعد المحاولة لاحقًا.']);
        }
        $data = $response->json();
        $amount = $data['amount'] ?? null;
        if (! is_array($data) || ! is_numeric($amount) || abs((float) $amount * 100 - $invoice->amount) > 0.00001
            || ($data['currency'] ?? null) !== $invoice->currency || ($data['live_mode'] ?? null) !== ($invoice->mode === 'live')
            || data_get($data, 'reference.order') !== $invoice->number
            || ! is_string($data['id'] ?? null) || ! preg_match('/^chg_[a-zA-Z0-9_-]+$/D', $data['id'])
            || (! $payload && $data['id'] !== $invoice->provider_id)) {
            throw ValidationException::withMessages(['payment' => 'بيانات عملية تاب لا تطابق الفاتورة. تواصل مع الإدارة.']);
        }

        return $data;
    }
}
