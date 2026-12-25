<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** When the store answered a permission request in the help chat. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('help_messages', fn (Blueprint $t) => $t->timestamp('answered_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('help_messages', fn (Blueprint $t) => $t->dropColumn('answered_at'));
    }
};
