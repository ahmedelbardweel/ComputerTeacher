<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['content_categories', 'course_units', 'lessons'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name): void {
                $this->base($table);
                $table->unique(['course_id', 'id']);
                if ($name === 'lessons') {
                    $table->unsignedBigInteger('course_unit_id');
                    $table->foreign(['course_id', 'course_unit_id'])->references(['course_id', 'id'])->on('course_units')->restrictOnDelete();
                    $table->unique(['course_unit_id', 'name']);
                } else {
                    $table->unique(['course_id', 'name']);
                }
            });
        }
        Schema::create('course_files', function (Blueprint $table): void {
            $this->base($table);
            $table->unsignedBigInteger('content_category_id');
            $table->unsignedBigInteger('course_unit_id')->nullable();
            $table->unsignedBigInteger('lesson_id')->nullable();
            $table->unsignedBigInteger('term_id')->nullable();
            $table->foreign(['course_id', 'content_category_id'])->references(['course_id', 'id'])->on('content_categories')->restrictOnDelete();
            $table->foreign(['course_id', 'course_unit_id'])->references(['course_id', 'id'])->on('course_units')->restrictOnDelete();
            $table->foreign(['course_id', 'lesson_id'])->references(['course_id', 'id'])->on('lessons')->restrictOnDelete();
            $table->foreign(['course_id', 'term_id'])->references(['course_id', 'term_id'])->on('course_offerings')->restrictOnDelete();
            $table->string('path')->unique();
            $table->string('original_name');
            $table->unsignedBigInteger('size');
            $table->boolean('is_free')->default(false);
        });
    }

    private function base(Blueprint $table): void
    {
        $table->id();
        $table->foreignId('course_id')->constrained()->restrictOnDelete();
        $table->string('name', 150);
        $table->unsignedSmallInteger('position')->default(1);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    }

    public function down(): void
    {
        foreach (['course_files', 'lessons', 'course_units', 'content_categories'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
