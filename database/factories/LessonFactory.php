<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\CourseUnit;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Lesson> */
class LessonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('Lesson ####-????'),
            'course_id' => Course::factory(),
            'position' => 1,
            'is_active' => true,
            'course_unit_id' => fn (array $attributes) => CourseUnit::factory()->create(['course_id' => $attributes['course_id']])->id,
        ];
    }
}
