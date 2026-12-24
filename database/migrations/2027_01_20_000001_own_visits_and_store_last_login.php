<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visitors', fn (Blueprint $t) => $t->boolean('is_own')->default(false));
        Schema::table('stores', fn (Blueprint $t) => $t->timestamp('last_login_at')->nullable());
        DB::table('visitors')->where('city', 'Local')->update(['is_own' => true]);
    }

    public function down(): void
    {
        Schema::table('visitors', fn (Blueprint $t) => $t->dropColumn('is_own'));
        Schema::table('stores', fn (Blueprint $t) => $t->dropColumn('last_login_at'));
    }
};
