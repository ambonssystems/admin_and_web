<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_themes', fn (Blueprint $t) => $t->decimal('price', 10, 2)->default(0));   // 0 = free
        Schema::table('stores', fn (Blueprint $t) => $t->unsignedBigInteger('theme_id')->nullable());  // null = the Ambons design
    }

    public function down(): void
    {
        Schema::table('demo_themes', fn (Blueprint $t) => $t->dropColumn('price'));
        Schema::table('stores', fn (Blueprint $t) => $t->dropColumn('theme_id'));
    }
};
