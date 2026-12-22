<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Invoice> */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'plan_id' => Plan::factory(), 'number' => (string) Str::ulid(), 'buyer' => fake()->name(), 'plan_name' => 'باقة تجريبية', 'amount' => 4990, 'currency' => 'SAR', 'gateway' => 'moyasar', 'mode' => 'test', 'status' => 'pending', 'valid_until' => today()->addDays(29), 'pay_before' => now()->addMinutes(30)];
    }
}
