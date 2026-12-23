<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 20);
            $table->string('code', 32);
            $table->string('name', 80);
            $table->string('layout', 20);
            $table->string('accent', 7);
            $table->string('decoration', 7)->default('#ae8539');
            $table->string('font', 20)->default('Tahoma');
            $table->string('heading', 70)->nullable();
            $table->string('footer', 90)->nullable();
            $table->boolean('enabled')->default(true);
            $table->string('audience', 20)->default('everyone');
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
            $table->unique(['kind', 'code']);
            $table->unique(['kind', 'name']);
        });

        Schema::create('document_template_plans', function (Blueprint $table): void {
            $table->foreignId('template_id')->constrained('document_templates')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->primary(['template_id', 'plan_id']);
        });

        foreach (['cv', 'certificate', 'report', 'portfolio'] as $kind) {
            foreach (['modern' => ['عصري', '#006C35'], 'classic' => ['كلاسيكي', '#23466a'], 'simple' => ['بسيط', '#25302e']] as $layout => [$name,$accent]) {
                DB::table('document_templates')->insert([
                    'kind' => $kind, 'code' => $layout, 'layout' => $layout, 'name' => $name, 'accent' => $accent,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_template_plans');
        Schema::dropIfExists('document_templates');
    }
};
