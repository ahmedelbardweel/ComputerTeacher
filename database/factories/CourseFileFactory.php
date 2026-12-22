<?php

namespace Database\Factories;

use App\Models\ContentCategory;
use App\Models\Course;
use App\Models\CourseFile;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CourseFile> */
class CourseFileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('CourseFile ####-????'),
            'course_id' => Course::factory(),
            'position' => 1,
            'is_active' => true,
            'content_category_id' => fn (array $attributes) => ContentCategory::factory()->create(['course_id' => $attributes['course_id']])->id,
            'path' => 'library/'.fake()->uuid().'.pdf',
            'original_name' => 'lesson.pdf',
            'size' => 1024,
        ];
    }
}
