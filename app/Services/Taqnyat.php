<?php

namespace App\Services;

use App\Models\MessageSetting;
use App\PhoneNumber;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class Taqnyat
{
    public static function recipient(string $phone): ?string
    {
        $phone = PhoneNumber::normalize($phone);
        $recipient = match (true) {
            preg_match('/^05\d{8}$/D', $phone) === 1 => '966'.substr($phone, 1),
            str_starts_with($phone, '00') => substr($phone, 2),
            default => ltrim($phone, '+'),
        };

        return preg_match('/^[1-9][0-9]{6,14}$/D', $recipient) ? $recipient : null;
    }

    public function send(MessageSetting $setting, string $recipient, #[\SensitiveParameter] string $body): bool
    {
        try {
            $response = Http::withToken($setting->credential())->asJson()->acceptJson()
                ->withoutRedirecting()->connectTimeout(4)->timeout(10)->post('https://api.taqnyat.sa/v1/messages', [
                    'sender' => $setting->sender_name, 'recipients' => [$recipient], 'body' => $body,
                ]);

            return $response->successful() && (int) $response->json('statusCode') === 201 && filled($response->json('messageId'));
        } catch (ConnectionException) {
            return false;
        }
    }
}
