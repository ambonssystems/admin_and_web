<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('partner_term_acceptances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $t->string('version', 40);
            $t->timestamp('accepted_at');
            $t->string('ip', 45)->nullable();
            $t->string('user_agent', 400)->nullable();
            $t->index(['partner_id', 'accepted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_term_acceptances');
    }
};
