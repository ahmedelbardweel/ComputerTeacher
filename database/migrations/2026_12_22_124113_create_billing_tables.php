<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120)->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('amount');
            $table->unsignedSmallInteger('days');
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
        });
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->ulid('number')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->string('buyer');
            $table->string('plan_name');
            $table->unsignedInteger('amount');
            $table->char('currency', 3)->default('SAR');
            $table->string('status', 20)->default('pending')->index();
            $table->string('gateway', 32);
            $table->string('mode', 12);
            $table->string('provider_id')->nullable()->unique();
            $table->text('checkout_url')->nullable();
            $table->dateTime('pay_before');
            $table->date('valid_until');
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });
        foreach (['plan', 'invoice'] as $type) {
            Schema::create($type.'_offerings', function (Blueprint $table) use ($type): void {
                $table->foreignId($type.'_id')->constrained()->cascadeOnDelete();
                $table->foreignId('course_offering_id')->constrained()->restrictOnDelete();
                $table->primary([$type.'_id', 'course_offering_id']);
                if ($type === 'invoice') {
                    $table->text('label');
                }
            });
        }
        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->unique()->constrained()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamp('suspended_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['subscriptions', 'invoice_offerings', 'plan_offerings', 'invoices', 'plans'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
