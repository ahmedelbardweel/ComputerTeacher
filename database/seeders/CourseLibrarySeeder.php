<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

class CourseLibrarySeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AcademicStructureSeeder::class);
        $course = Course::where('name', 'تقنية رقمية 1')->whereHas('grade', fn ($query) => $query->where('name', 'الأول الثانوي'))->firstOrFail();
        $course->categories()->firstOrCreate(['name' => 'العروض التقديمية']);
        $unit = $course->units()->firstOrCreate(['name' => 'الوحدة الأولى']);
        $course->lessons()->firstOrCreate(['name' => 'الدرس الأول', 'course_unit_id' => $unit->id]);
    }
}
