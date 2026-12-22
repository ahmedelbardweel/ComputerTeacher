<?php

namespace Database\Factories;

use App\Models\Grade;
use App\Models\Stage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Grade> */
class GradeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('Grade ####-????'),
            'is_active' => true,
            'stage_id' => Stage::factory(),
        ];
    }
}
