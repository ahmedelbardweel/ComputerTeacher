<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CourseOffering> */
class CourseOfferingFactory extends Factory
{
    public function definition(): array
    {
        return ['course_id' => Course::factory(), 'term_id' => Term::factory()];
    }
}
