<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_products', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('store_id')->index();
            $t->string('category', 60);
            $t->string('name', 120);
            $t->string('salt', 160)->nullable();
            $t->string('pack', 60)->nullable();
            $t->decimal('mrp', 10, 2);
            $t->unsignedTinyInteger('status')->default(0);   // 0 available, 1 limited, 2 out of stock (the site's codes)
            $t->boolean('rx')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_products');
    }
};
