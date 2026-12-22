<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
            $table->string('subject', 150);
            $table->string('category', 30);
            $table->string('priority', 15);
            $table->string('status', 24);
            $table->unsignedBigInteger('last_message_id')->nullable()->index();
            $table->timestamps();
            $table->index(['teacher_id', 'status']);
            $table->index(['status', 'priority']);
        });
        Schema::create('support_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->boolean('from_staff');
            $table->string('kind', 15);
            $table->text('body')->nullable();
            $table->timestamp('created_at');
            $table->index(['ticket_id', 'from_staff', 'id']);
        });
        Schema::create('support_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('message_id')->constrained('support_messages')->cascadeOnDelete();
            $table->string('path')->unique();
            $table->string('name');
            $table->unsignedInteger('size');
        });
        Schema::create('support_staff_reads', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('message_id')->constrained('support_messages')->cascadeOnDelete();
            $table->primary(['user_id', 'message_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_staff_reads');
        Schema::dropIfExists('support_attachments');
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_tickets');
    }
};
