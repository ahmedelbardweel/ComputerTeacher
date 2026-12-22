<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('region', 100)->nullable();
            $table->string('education_department', 150)->nullable();
            $table->string('school', 150)->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->string('phone_code_hash')->nullable();
            $table->timestamp('phone_code_expires_at')->nullable();
            $table->unsignedTinyInteger('phone_code_attempts')->default(0);
        });
        foreach (['plans', 'invoices', 'subscriptions'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->unsignedSmallInteger('device_limit')->default(4);
            });
        }
        Schema::create('user_devices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 100);
            $table->ipAddress('ip_address')->nullable();
            $table->boolean('remembered')->default(false);
            $table->timestamp('last_seen_at')->index();
            $table->timestamp('created_at');
        });
        Schema::create('subscription_devices', function (Blueprint $table): void {
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->constrained('user_devices')->cascadeOnDelete();
            $table->timestamp('created_at');
            $table->primary(['subscription_id', 'device_id']);
        });
        Schema::create('login_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 100);
            $table->ipAddress('ip_address')->nullable();
            $table->string('result', 20);
            $table->timestamp('created_at');
            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        foreach (['login_events', 'subscription_devices', 'user_devices'] as $name) {
            Schema::dropIfExists($name);
        }
        foreach (['plans', 'invoices', 'subscriptions'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('device_limit'));
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['region', 'education_department', 'school', 'phone_verified_at', 'phone_code_hash', 'phone_code_expires_at', 'phone_code_attempts']));
    }
};
