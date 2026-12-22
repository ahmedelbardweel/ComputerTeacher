<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GatewayConnection
{
    /** @return array{ok:bool,message:string} */
    public function check(string $gateway, #[\SensitiveParameter] string $secret): array
    {
        $client = Http::acceptJson()->withoutRedirecting()->connectTimeout(4)->timeout(10);

        // Both operations only list records. Filter the result and never return merchant data to the browser.
        try {
            $response = match ($gateway) {
                'tap' => $client->withToken($secret)->post('https://api.tap.company/v2/charges/list', ['limit' => 1]),
                'moyasar' => $client->withBasicAuth($secret, '')->get('https://api.moyasar.com/v1/invoices', [
                    'id' => (string) Str::uuid(),
                ]),
            };
        } catch (ConnectionException) {
            return ['ok' => false, 'message' => 'تعذّر الاتصال بالبوابة. تحقق من اتصال الخادم وأعد المحاولة.'];
        }

        $list = $gateway === 'tap' ? 'charges' : 'invoices';
        $data = $response->json();
        if ($response->ok() && is_array($data[$list] ?? null) && array_is_list($data[$list]) && empty($data['errors'])) {
            return ['ok' => true, 'message' => 'نجح الاتصال. قبلت البوابة المفتاح لطلب القراءة.'];
        }

        $message = match (true) {
            $response->unauthorized(), $gateway === 'tap' && in_array(data_get($data, 'errors.0.code'), ['2104', 2104], true) => 'رفضت البوابة المفتاح. تحقق من المفتاح والوضع المختار.',
            $response->forbidden() => 'رفضت البوابة طلب القراءة. تحقق من صلاحيات المفتاح لدى البوابة.',
            $response->status() === 429 => 'تجاوزت حد الطلبات لدى البوابة. أعد المحاولة بعد قليل.',
            $response->serverError() => 'حدث عطل لدى البوابة. أعد المحاولة لاحقًا.',
            default => 'تعذّر تأكيد صلاحية المفتاح من رد البوابة. راجع الإعدادات وأعد المحاولة.',
        };

        return ['ok' => false, 'message' => $message];
    }
}
