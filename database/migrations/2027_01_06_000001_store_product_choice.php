<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('stores', fn (Blueprint $t) => $t->string('product', 60)->nullable()->after('city'));
        DB::table('demo_products')->where('slug', 'medical-store')->where('name', 'Medical store')->update(['name' => 'Medical store website']);
    }

    public function down(): void
    {
        Schema::table('stores', fn (Blueprint $t) => $t->dropColumn('product'));
    }
};
