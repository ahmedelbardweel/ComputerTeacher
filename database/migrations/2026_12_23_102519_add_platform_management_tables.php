<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->json('staff_permissions')->nullable());
        Schema::create('site_options', function (Blueprint $table): void {
            $table->id();
            $table->json('settings');
        });
        Schema::create('announcements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('author_id')->constrained('users');
            $table->string('title', 120);
            $table->text('body');
            $table->timestamp('created_at');
        });
        Schema::create('announcement_recipients', function (Blueprint $table): void {
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['announcement_id', 'user_id']);
        });
        Schema::create('operating_expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id')->constrained('users');
            $table->string('description', 120);
            $table->date('spent_on')->index();
            $table->unsignedBigInteger('amount');
            $table->timestamp('created_at');
        });
        Schema::create('visitor_messages', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('email');
            $table->text('body');
            $table->timestamp('created_at');
            $table->timestamp('handled_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['announcement_recipients', 'announcements', 'operating_expenses', 'visitor_messages', 'site_options'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('staff_permissions'));
    }
};
