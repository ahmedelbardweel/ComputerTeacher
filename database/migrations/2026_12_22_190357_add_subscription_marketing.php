<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', fn (Blueprint $table) => $table->unsignedSmallInteger('trial_days')->default(0));
        Schema::table('course_offerings', fn (Blueprint $table) => $table->unsignedInteger('addon_amount')->nullable());
        Schema::create('billing_preferences', function (Blueprint $table): void {
            $table->id();
            $table->json('tax')->nullable();
            $table->boolean('auto_email')->default(false);
        });
        Schema::create('promotions', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 40)->nullable()->unique();
            $table->foreignId('plan_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 12);
            $table->unsignedInteger('value');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedInteger('usage_limit')->nullable();
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });
        Schema::table('invoices', function (Blueprint $table): void {
            $table->string('kind', 16)->default('plan');
            $table->foreignId('parent_invoice_id')->nullable()->constrained('invoices')->restrictOnDelete();
            $table->date('valid_from')->nullable();
            $table->foreignId('promotion_id')->nullable()->constrained()->nullOnDelete();
            $table->json('pricing')->nullable();
        });
        Schema::create('refund_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->unique()->constrained()->restrictOnDelete();
            $table->text('reason');
            $table->string('status', 20)->default('pending')->index();
            $table->text('response')->nullable();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_requests');
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_invoice_id');
            $table->dropConstrainedForeignId('promotion_id');
            $table->dropColumn(['kind', 'valid_from', 'pricing']);
        });
        Schema::dropIfExists('promotions');
        Schema::dropIfExists('billing_preferences');
        Schema::table('course_offerings', fn (Blueprint $table) => $table->dropColumn('addon_amount'));
        Schema::table('plans', fn (Blueprint $table) => $table->dropColumn('trial_days'));
    }
};
