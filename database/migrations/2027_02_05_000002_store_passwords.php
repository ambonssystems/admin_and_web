<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Store owners' password, their own 2FA choice (off unless they turn it on) and a record of password logins and resets. Only adds. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $t) {
            $t->string('password')->nullable();
            $t->boolean('two_factor')->default(false);
            $t->timestamp('mobile_verified_at')->nullable();
        });
        Schema::create('store_auth_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 20);   // login | forgot | bad_code | bad_password | password_set | reset
            $t->string('ip', 45);
            $t->string('agent', 190)->nullable();
            $t->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_auth_events');
        Schema::table('stores', fn (Blueprint $t) => $t->dropColumn(['password', 'two_factor', 'mobile_verified_at']));
    }
};
