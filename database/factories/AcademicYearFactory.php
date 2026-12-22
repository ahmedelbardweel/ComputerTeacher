<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AcademicYear> */
class AcademicYearFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('AcademicYear ####-????'),
            'is_active' => true,
            'starts_on' => '2026-08-01', 'ends_on' => '2027-07-31',
        ];
    }
}
