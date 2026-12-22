<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('service', 20)->unique();
            $table->boolean('enabled')->default(false);
            $table->string('login')->nullable();
            $table->string('sender_email')->nullable();
            $table->string('sender_name', 100)->nullable();
            $table->text('secret')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_settings');
    }
};
