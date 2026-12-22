<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('license_lessons', function (Blueprint $table): void {
            $table->string('material_url', 1000)->nullable();
            $table->string('path')->nullable();
            $table->string('filename')->nullable();
            $table->unsignedInteger('revision')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('license_lessons', fn (Blueprint $table) => $table->dropColumn(['material_url', 'path', 'filename', 'revision']));
    }
};
