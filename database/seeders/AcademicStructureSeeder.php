<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Stage;
use Illuminate\Database\Seeder;

class AcademicStructureSeeder extends Seeder
{
    public function run(): void
    {
        $year = AcademicYear::firstOrCreate(['name' => '2026 / 2027'], ['starts_on' => '2026-08-01', 'ends_on' => '2027-07-31']);
        $term = $year->terms()->firstOrCreate(['name' => 'الفصل الأول'], ['starts_on' => '2026-08-01', 'ends_on' => '2026-12-31']);
        $stage = Stage::firstOrCreate(['name' => 'المرحلة الثانوية']);
        $grade = $stage->grades()->firstOrCreate(['name' => 'الأول الثانوي']);
        $grade->courses()->firstOrCreate(['name' => 'تقنية رقمية 1'])->terms()->syncWithoutDetaching([$term->id]);
    }
}
