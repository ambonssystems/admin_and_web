<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_products', fn (Blueprint $t) => $t->unsignedInteger('high_at')->nullable());   // empty = never "too much"
    }

    public function down(): void
    {
        Schema::table('store_products', fn (Blueprint $t) => $t->dropColumn('high_at'));
    }
};
