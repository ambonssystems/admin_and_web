<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_events', function (Blueprint $t) {
            $t->id();
            $t->string('ip', 45);
            $t->string('kind', 30);
            $t->string('path', 190);
            $t->string('agent', 190)->nullable();
            $t->unsignedBigInteger('store_id')->nullable();
            $t->timestamp('created_at')->index();
            $t->index(['ip', 'created_at']);
        });
        Schema::create('blocked_ips', function (Blueprint $t) {
            $t->id();
            $t->string('ip', 45)->unique();
            $t->string('reason', 120)->nullable();
            $t->timestamp('until')->nullable();   // null = until an admin removes it
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_events');
        Schema::dropIfExists('blocked_ips');
    }
};
