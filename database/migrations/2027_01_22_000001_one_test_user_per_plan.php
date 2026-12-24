<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!app()->environment(['local', 'testing'])) return;   // the live database is shared: never touch its test users
        \App\Services\PlanTestUsers::sync();
        DB::table('test_users')->where('type', 'store')->where('email', 'like', 'plan-%@ambons.test')->update(['is_enabled' => true]);
    }

    public function down(): void
    {
    }
};
