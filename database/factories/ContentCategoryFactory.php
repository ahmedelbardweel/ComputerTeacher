<?php

namespace Database\Factories;

use App\Models\ContentCategory;
use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ContentCategory> */
class ContentCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('ContentCategory ####-????'),
            'course_id' => Course::factory(),
            'position' => 1,
            'is_active' => true,

        ];
    }
}
