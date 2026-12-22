<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\MessageSetting;
use Illuminate\Mail\MailManager;
use Illuminate\Mail\Message;
use Illuminate\Notifications\Messages\MailMessage;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\TransportInterface;

class BrevoMailer
{
    public function __construct(private MailManager $mail) {}

    private function smtp(MessageSetting $setting): array
    {
        return [
            'transport' => 'smtp', 'scheme' => 'smtp', 'host' => 'smtp-relay.brevo.com', 'port' => 587,
            'auto_tls' => true, 'require_tls' => true, 'timeout' => 10,
            'username' => $setting->login, 'password' => $setting->credential(),
        ];
    }

    public function transport(): TransportInterface
    {
        $setting = MessageSetting::forService('brevo');
        if (! $setting->enabled || ! $setting->credential()) {
            throw new TransportException('Brevo is unavailable.');
        }

        return $this->mail->createSymfonyTransport($this->smtp($setting));
    }

    public function accountMessage(): MailMessage
    {
        $setting = MessageSetting::forService('brevo');
        if (! $setting->exists) {
            return new MailMessage;
        }
        if (! $setting->enabled) {
            throw new TransportException('Brevo is disabled.');
        }
        $this->mail->purge('brevo');

        return (new MailMessage)->mailer('brevo')->from($setting->sender_email, $setting->sender_name);
    }

    public function invoice(MessageSetting $setting, Invoice $invoice): bool
    {
        $mailer = $this->mail->build($this->smtp($setting));
        $url = rtrim(config('app.url'), '/').route('billing.show', $invoice, false);

        return $mailer->send('mail.alert', compact('invoice', 'url'), function (Message $message) use ($setting, $invoice): void {
            $message->from($setting->sender_email, $setting->sender_name)->to($invoice->user->email)
                ->subject('فاتورة معلم الحاسب · '.$invoice->number);
        }) !== null;
    }

    public function test(MessageSetting $setting, string $recipient): bool
    {
        $mailer = $this->mail->build($this->smtp($setting));

        return $mailer->raw('هذه رسالة اختبار من منصة معلم الحاسب للتأكد من إعدادات البريد. لا يلزم اتخاذ أي إجراء.',
            function (Message $message) use ($setting, $recipient): void {
                $message->from($setting->sender_email, $setting->sender_name)
                    ->to($recipient)->subject('اختبار إرسال البريد · معلم الحاسب');
            }) !== null;
    }
}
