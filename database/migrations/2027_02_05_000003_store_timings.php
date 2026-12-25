<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Opening hours the owner fills in: the store website shows them and its Open/Closed board follows them. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $t) {
            $t->string('opens_at', 5)->nullable();
            $t->string('closes_at', 5)->nullable();
            $t->unsignedTinyInteger('closed_day')->nullable();   // 0 = Sunday
        });
    }

    public function down(): void
    {
        Schema::table('stores', fn (Blueprint $t) => $t->dropColumn(['opens_at', 'closes_at', 'closed_day']));
    }
};
