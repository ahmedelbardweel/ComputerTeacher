<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereIn('role', ['content', 'support', 'finance'])->update(['role' => 'admin']);
    }

    public function down(): void
    {
        // The previous roles cannot be inferred after merging. Use the read-only support role.
        DB::table('users')->where('role', 'admin')->update(['role' => 'support']);
    }
};
