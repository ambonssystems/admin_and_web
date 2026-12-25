<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Support staff, the store's consent for them, what they did, and chat flags. Only adds. */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('support_staff', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('email', 190)->unique();
            $t->string('type', 12)->default('support');   // support | technical
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('support_grants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('consent', 600);   // the exact words the owner agreed to
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
        });
        Schema::create('support_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('who', 120);
            $t->string('action', 200);
            $t->timestamps();
        });
        Schema::table('help_tickets', function (Blueprint $t) {
            $t->string('flag', 20)->nullable();   // delete_request | dispute | unsolved
            $t->string('flag_by', 120)->nullable();
        });
        Schema::table('stores', fn (Blueprint $t) => $t->boolean('terminal_on')->default(false));
    }

    public function down(): void
    {
        Schema::table('stores', fn (Blueprint $t) => $t->dropColumn('terminal_on'));
        Schema::table('help_tickets', fn (Blueprint $t) => $t->dropColumn(['flag', 'flag_by']));
        Schema::dropIfExists('support_logs');
        Schema::dropIfExists('support_grants');
        Schema::dropIfExists('support_staff');
    }
};
