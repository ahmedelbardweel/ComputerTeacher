<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('file_daily_stats', function (Blueprint $table): void {
            $table->date('activity_date');
            // Keep historical totals even if the file or the teacher's private history is removed.
            $table->unsignedBigInteger('course_file_id');
            $table->unsignedBigInteger('previews')->default(0);
            $table->unsignedBigInteger('downloads')->default(0);
            $table->primary(['activity_date', 'course_file_id']);
        });

        $views = DB::table('teacher_views')->whereNotNull('course_file_id')
            ->selectRaw('DATE(viewed_at) as activity_date, course_file_id, COUNT(*) as previews, 0 as downloads')
            ->groupByRaw('DATE(viewed_at), course_file_id');
        $downloads = DB::table('teacher_downloads')
            ->selectRaw('DATE(created_at) as activity_date, course_file_id, 0 as previews, COUNT(*) as downloads')
            ->groupByRaw('DATE(created_at), course_file_id');
        DB::table('file_daily_stats')->insertUsing(
            ['activity_date', 'course_file_id', 'previews', 'downloads'],
            DB::query()->fromSub($views->unionAll($downloads), 'activity')
                ->selectRaw('activity_date, course_file_id, SUM(previews), SUM(downloads)')
                ->groupBy('activity_date', 'course_file_id')
        );

        Schema::table('invoices', fn (Blueprint $table) => $table->index(['mode', 'status', 'paid_at']));
        Schema::table('login_events', fn (Blueprint $table) => $table->index(['created_at', 'result', 'user_id']));
        Schema::table('users', fn (Blueprint $table) => $table->index(['role', 'created_at']));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropIndex(['role', 'created_at']));
        Schema::table('login_events', fn (Blueprint $table) => $table->dropIndex(['created_at', 'result', 'user_id']));
        Schema::table('invoices', fn (Blueprint $table) => $table->dropIndex(['mode', 'status', 'paid_at']));
        Schema::dropIfExists('file_daily_stats');
    }
};
