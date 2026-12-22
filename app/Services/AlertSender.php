<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\MessageSetting;
use Illuminate\Support\Facades\DB;
use Throwable;

class AlertSender
{
    public const LABELS = ['pending' => 'بانتظار الإرسال', 'sending' => 'جارٍ الإرسال', 'sent' => 'قبلها مزود البريد', 'failed' => 'تعذر تأكيد الإرسال', 'unverified' => 'البريد غير موثق', 'disabled' => 'الخدمة متوقفة', 'skipped' => 'الفاتورة غير مؤهلة'];

    public function __construct(private BrevoMailer $mailer) {}

    public function send(Invoice $bill, bool $automatic = false): string
    {
        DB::table('invoice_mail')->insertOrIgnore(['invoice_id' => $bill->id, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        $query = DB::table('invoice_mail')->where('invoice_id', $bill->id);
        $claimed = (clone $query)->when($automatic, fn ($q) => $q->where('status', 'pending'), fn ($q) => $q->where('status', '!=', 'sending'))
            ->update(['status' => 'sending', 'updated_at' => now()]);
        if (! $claimed) {
            return 'sending';
        }
        try {
            $bill->refresh()->load(['user', 'offerings']);
            $service = MessageSetting::forService('brevo');
            $status = match (true) {
                $bill->status !== 'paid' || $bill->mode !== 'live' || $bill->amount <= 0 || ! $bill->user->is_active => 'skipped',
                ! $bill->user->hasVerifiedEmail() => 'unverified',
                ! $service->enabled || ! $service->credential() => 'disabled',
                $this->mailer->invoice($service, $bill) => 'sent',
                default => 'failed',
            };
        } catch (Throwable) {
            $status = 'failed';
        }
        $query->update(['status' => $status, 'updated_at' => now()]);

        return $status;
    }
}
