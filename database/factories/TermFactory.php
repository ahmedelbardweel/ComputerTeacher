<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Term> */
class TermFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('Term ####-????'),
            'is_active' => true,
            'academic_year_id' => AcademicYear::factory(), 'starts_on' => '2026-08-01', 'ends_on' => '2026-12-31',
        ];
    }
}
