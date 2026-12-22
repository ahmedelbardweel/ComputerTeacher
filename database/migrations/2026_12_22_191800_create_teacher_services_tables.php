<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('title', 150);
            $table->string('template', 20);
            $table->json('data');
            $table->timestamps();
            $table->index(['user_id', 'kind', 'updated_at']);
        });
        Schema::create('document_evidence', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained('teacher_documents')->cascadeOnDelete();
            $table->string('name');
            $table->string('path')->unique();
            $table->unsignedInteger('size');
            $table->string('mime', 50);
        });
        Schema::create('teacher_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('subject', 100);
            $table->string('kind', 15);
            $table->text('prompt');
            $table->json('choices');
            $table->text('answer');
            $table->unsignedSmallInteger('points');
            $table->timestamps();
            $table->index(['user_id', 'subject']);
        });
        Schema::create('license_lessons', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 150);
            $table->string('section', 100);
            $table->text('content');
            $table->text('question');
            $table->json('choices');
            $table->unsignedTinyInteger('correct');
            $table->text('explanation');
            $table->unsignedSmallInteger('position');
            $table->boolean('published');
            $table->timestamps();
        });
        Schema::create('license_progress', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained('license_lessons')->cascadeOnDelete();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('updated_at');
            $table->primary(['user_id', 'lesson_id']);
        });

    }

    public function down(): void
    {
        foreach (['license_progress', 'license_lessons', 'teacher_questions', 'document_evidence', 'teacher_documents'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
