<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_themes', fn (Blueprint $t) => $t->boolean('is_free')->default(false));
    }

    public function down(): void
    {
        Schema::table('demo_themes', fn (Blueprint $t) => $t->dropColumn('is_free'));
    }
};
