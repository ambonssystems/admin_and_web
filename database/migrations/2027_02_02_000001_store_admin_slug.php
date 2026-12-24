<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The owner's own word for <store address>/admin. Empty = "admin". */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('stores', fn (Blueprint $t) => $t->string('admin_slug', 30)->nullable());
    }

    public function down(): void
    {
        Schema::table('stores', fn (Blueprint $t) => $t->dropColumn('admin_slug'));
    }
};
