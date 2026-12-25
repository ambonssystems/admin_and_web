<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The website chip (stock and inspection) and who opened a store's certificates or QR. Only adds. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $t) {
            $t->boolean('site_chip')->default(false);
            $t->date('inspected_on')->nullable();
            $t->string('inspected_by', 120)->nullable();
            $t->date('stock_removed_on')->nullable();
            $t->unsignedInteger('stock_removed')->default(0);
        });
        Schema::create('licence_views', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('email', 190);
            $t->string('what', 30);   // drug | pharmacy | p-... | qr
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('licence_views');
        Schema::table('stores', fn (Blueprint $t) => $t->dropColumn(['site_chip', 'inspected_on', 'inspected_by', 'stock_removed_on', 'stock_removed']));
    }
};
