<?php

namespace Database\Factories;

use App\Models\GatewaySetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GatewaySetting> */
class GatewaySettingFactory extends Factory
{
    public function definition(): array
    {
        return ['gateway' => 'tap', 'mode' => 'test', 'enabled' => false, 'test_secret' => 'sk_test_'.fake()->uuid()];
    }
}
