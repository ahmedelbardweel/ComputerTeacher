<?php

namespace Database\Seeders;

use App\Services\PaymentGateways;
use Illuminate\Database\Seeder;

class GatewaySettingSeeder extends Seeder
{
    public function run(PaymentGateways $gateways): void
    {
        foreach ($gateways->settings() as $setting) {
            if (! $setting->exists) {
                $setting->save();
            }
        }
    }
}
