<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Only a count per day: nothing about who visited.
        Schema::create('store_visits', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('store_id');
            $t->date('day');
            $t->unsignedInteger('views')->default(0);
            $t->unique(['store_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_visits');
    }
};
