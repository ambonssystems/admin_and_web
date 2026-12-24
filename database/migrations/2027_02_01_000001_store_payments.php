<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 5);                      // plan | theme
            $t->unsignedBigInteger('item_id');
            $t->decimal('amount', 10, 2);
            $t->string('ref', 30);                      // order number written into the UPI note
            $t->string('utr', 12)->unique();            // one bank transfer pays once
            $t->string('screenshot')->nullable();       // private disk
            $t->string('status', 8)->default('pending'); // pending | approved | rejected
            $t->string('note', 300)->nullable();
            $t->timestamps();
            $t->index(['store_id', 'kind', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_payments');
    }
};
