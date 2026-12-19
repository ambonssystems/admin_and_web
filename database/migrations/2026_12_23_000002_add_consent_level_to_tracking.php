<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('analytics_events', fn (Blueprint $t) => $t->string('consent_level', 10)->nullable()); // all | default
        Schema::table('visitors', fn (Blueprint $t) => $t->string('consent_level', 10)->nullable());
    }

    public function down(): void
    {
        Schema::table('analytics_events', fn (Blueprint $t) => $t->dropColumn('consent_level'));
        Schema::table('visitors', fn (Blueprint $t) => $t->dropColumn('consent_level'));
    }
};
