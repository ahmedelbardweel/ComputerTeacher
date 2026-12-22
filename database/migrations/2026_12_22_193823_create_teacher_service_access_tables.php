<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_services', function (Blueprint $table): void {
            $table->string('code', 32)->primary();
            $table->boolean('enabled')->default(true);
            $table->string('audience', 20)->default('everyone');
            $table->unsignedInteger('revision')->default(1);
        });

        foreach (['portfolio', 'cv', 'report', 'certificate', 'exam', 'tracking', 'active', 'questions', 'license', 'print'] as $code) {
            DB::table('teacher_services')->insert(['code' => $code]);
        }

        Schema::create('plan_services', function (Blueprint $table): void {
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->string('service', 32);
            $table->foreign('service')->references('code')->on('teacher_services')->cascadeOnDelete();
            $table->primary(['plan_id', 'service']);
        });

        Schema::create('subscription_services', function (Blueprint $table): void {
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->string('service', 32);
            $table->foreign('service')->references('code')->on('teacher_services')->cascadeOnDelete();
            $table->boolean('allowed');
            $table->primary(['subscription_id', 'service']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_services');
        Schema::dropIfExists('plan_services');
        Schema::dropIfExists('teacher_services');
    }
};
