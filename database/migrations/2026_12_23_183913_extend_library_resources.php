<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_files', function (Blueprint $table): void {
            $table->string('path')->nullable()->change();
            $table->boolean('is_public')->default(false);
            $table->string('region', 100)->nullable();
            $table->string('resource_group', 150)->nullable();
            $table->string('variant', 16)->default('material');
            $table->text('external_url')->nullable();
            $table->index(['is_public', 'is_free', 'is_active']);
        });
        Schema::create('teacher_category_preferences', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('content_category_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->boolean('pinned');
            $table->boolean('hidden');
            $table->primary(['user_id', 'content_category_id']);
        });
    }

    public function down(): void
    {
        if (DB::table('course_files')->whereNull('path')->exists()) {
            throw new RuntimeException('Convert external resources to files before rolling back.');
        }
        Schema::dropIfExists('teacher_category_preferences');
        Schema::table('course_files', function (Blueprint $table): void {
            $table->dropIndex(['is_public', 'is_free', 'is_active']);
            $table->dropColumn(['is_public', 'region', 'resource_group', 'variant', 'external_url']);
            $table->string('path')->nullable(false)->change();
        });
    }
};
