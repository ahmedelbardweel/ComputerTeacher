<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\CourseUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CourseUnit> */
class CourseUnitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('CourseUnit ####-????'),
            'course_id' => Course::factory(),
            'position' => 1,
            'is_active' => true,

        ];
    }
}
