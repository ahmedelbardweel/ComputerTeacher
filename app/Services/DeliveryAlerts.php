<?php

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

class DeliveryAlerts
{
    public function automatic(): bool
    {
        return (bool) DB::table('billing_preferences')->where('id', 1)->value('auto_email');
    }

    public function queueInvoice(Invoice $bill): void
    {
        if ($bill->status === 'paid' && $bill->mode === 'live' && $bill->amount > 0 && $this->automatic()) {
            DB::table('invoice_mail')->insertOrIgnore(['invoice_id' => $bill->id, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
