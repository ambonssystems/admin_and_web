<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('admin_users', function (Blueprint $t) {
            $t->text('two_factor_secret')->nullable();          // encrypted; exactly one per admin
            $t->timestamp('two_factor_confirmed_at')->nullable(); // set only after a valid code was entered
            $t->boolean('two_factor_enabled')->default(false);  // on/off switch; the secret survives turning it off
            $t->unsignedBigInteger('two_factor_last_step')->nullable(); // blocks replaying a used code
            $t->text('two_factor_recovery_codes')->nullable();  // encrypted JSON list of hashed codes
        });

        Schema::create('admin_trusted_devices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('admin_user_id')->constrained('admin_users')->cascadeOnDelete();
            $t->string('token_hash', 64)->unique();
            $t->string('user_agent', 255)->nullable();
            $t->timestamp('expires_at');
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_trusted_devices');
        Schema::table('admin_users', function (Blueprint $t) {
            $t->dropColumn(['two_factor_secret', 'two_factor_confirmed_at', 'two_factor_enabled', 'two_factor_last_step', 'two_factor_recovery_codes']);
        });
    }
};
