<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['teacher_favorites', 'teacher_downloads'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('course_file_id')->constrained()->cascadeOnDelete();
                $table->timestamp('created_at');
                $table->index(['user_id', 'id']);
                if ($name === 'teacher_favorites') {
                    $table->unique(['user_id', 'course_file_id']);
                } else {
                    $table->index(['user_id', 'course_file_id']);
                }
            });
        }
        Schema::create('teacher_views', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_unit_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('course_file_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('term_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('resource', 50);
            $table->dateTime('viewed_at', 6);
            $table->unique(['user_id', 'resource']);
            $table->index(['user_id', 'viewed_at']);
        });
        Schema::create('teacher_course_preferences', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->boolean('pinned')->default(false);
            $table->boolean('hidden')->default(false);
            $table->primary(['user_id', 'course_id']);
        });
        Schema::create('teacher_notice_reads', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->unsignedBigInteger('item_id');
            $table->timestamp('read_at');
            $table->primary(['user_id', 'kind', 'item_id']);
        });
    }

    public function down(): void
    {
        foreach (['teacher_notice_reads', 'teacher_course_preferences', 'teacher_views', 'teacher_downloads', 'teacher_favorites'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
