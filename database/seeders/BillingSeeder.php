<?php

namespace Database\Seeders;

use App\Models\CourseOffering;
use App\Models\Plan;
use Illuminate\Database\Seeder;

class BillingSeeder extends Seeder
{
    public function run(): void
    {
        $offering = CourseOffering::factory()->create();
        Plan::factory()->create(['is_active' => false])->offerings()->attach($offering);
    }
}
