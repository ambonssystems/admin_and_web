<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->timestamp('seen_at')->nullable()->index();   // null = admin has not opened it yet ("New request")
        });
        DB::table('partners')->where('status', '!=', 'pending')->update(['seen_at' => DB::raw('COALESCE(reviewed_at, created_at)')]);
    }

    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->dropColumn('seen_at');
        });
    }
};
