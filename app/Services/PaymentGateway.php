<?php

namespace App\Services;

use App\Models\Invoice;

interface PaymentGateway
{
    /** @return array{provider_id:string, checkout_url:string} */
    public function create(Invoice $invoice): array;

    public function verify(Invoice $invoice): string;
}
