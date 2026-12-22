<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Subscription> */
class SubscriptionFactory extends Factory
{
    public function definition(): array
    {
        return ['invoice_id' => Invoice::factory()->state(['status' => 'paid', 'paid_at' => now()]), 'starts_on' => today()->toDateString(), 'ends_on' => today()->addDays(29)->toDateString()];
    }
}
