<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Plan> */
class PlanFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->bothify('باقة ####-????'), 'days' => 30, 'amount' => 4990, 'is_active' => true];
    }
}
