<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table): void {
            $this->base($table);
            $table->unique('name');
            $table->date('starts_on');
            $table->date('ends_on');
        });

        Schema::create('terms', function (Blueprint $table): void {
            $this->base($table);
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->unique(['academic_year_id', 'name']);
            $table->date('starts_on');
            $table->date('ends_on');
        });

        Schema::create('stages', function (Blueprint $table): void {
            $this->base($table);
            $table->unique('name');
        });

        Schema::create('grades', function (Blueprint $table): void {
            $this->base($table);
            $table->foreignId('stage_id')->constrained()->restrictOnDelete();
            $table->unique(['stage_id', 'name']);
        });

        Schema::create('courses', function (Blueprint $table): void {
            $this->base($table);
            $table->foreignId('grade_id')->constrained()->restrictOnDelete();
            $table->unique(['grade_id', 'name']);
        });

        Schema::create('course_offerings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('term_id')->constrained()->restrictOnDelete();
            $table->unique(['course_id', 'term_id']);
            $table->timestamps();
        });
    }

    private function base(Blueprint $table): void
    {
        $table->id();
        $table->string('name', 120);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    }

    public function down(): void
    {
        foreach (['course_offerings', 'courses', 'grades', 'stages', 'terms', 'academic_years'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
