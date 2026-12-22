<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Services\AlertSender;
use App\Services\DeliveryAlerts;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('invoices:mail')]
#[Description('إرسال نسخ الفواتير المدفوعة المعلقة عبر البريد')]
class SendAlerts extends Command
{
    public function handle(DeliveryAlerts $alerts, AlertSender $sender): int
    {
        DB::table('invoice_mail')->where('status', 'sending')->where('updated_at', '<', now()->subMinutes(20))->update(['status' => 'failed', 'updated_at' => now()]);
        if (! $alerts->automatic()) {
            return self::SUCCESS;
        }
        $ids = DB::table('invoice_mail')->where('status', 'pending')->oldest('id')->limit(25)->pluck('invoice_id');
        foreach (Invoice::whereKey($ids)->get() as $invoice) {
            $sender->send($invoice, true);
        }

        return self::SUCCESS;
    }
}
