<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gateway_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('gateway', 20)->unique();
            $table->boolean('enabled')->default(false);
            $table->string('mode', 8)->default('test');
            $table->text('test_secret')->nullable();
            $table->text('live_secret')->nullable();
            $table->string('merchant_id', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gateway_settings');
    }
};
