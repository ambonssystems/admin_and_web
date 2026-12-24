<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The free trial length is weeks + days + hours, all set in Admin > Plans. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $t) {
            $t->unsignedTinyInteger('trial_days')->default(0);
            $t->unsignedTinyInteger('trial_hours')->default(0);
        });
        // the length is no longer part of the name (and the dash in it could not be saved from the admin editor)
        DB::table('plans')->where('is_trial', true)->where('name', 'Free trial – 3 weeks')->update(['name' => 'Free trial']);
    }

    public function down(): void
    {
        Schema::table('plans', fn (Blueprint $t) => $t->dropColumn(['trial_days', 'trial_hours']));
    }
};
