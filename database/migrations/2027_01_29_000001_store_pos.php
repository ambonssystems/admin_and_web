<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_products', function (Blueprint $t) {
            $t->unsignedInteger('qty')->nullable();   // null = not counted, the owner picks the availability by hand
            $t->unsignedInteger('low_at')->default(10);
            $t->string('batch', 30)->nullable();
            $t->date('expiry')->nullable();   // last day of the expiry month
            $t->string('barcode', 20)->nullable();
            $t->unsignedTinyInteger('gst_rate')->default(5);
            $t->string('hsn', 8)->nullable();
            $t->boolean('on_website')->default(true);
        });
        Schema::create('store_bills', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('store_id');
            $t->string('fy', 5);
            $t->unsignedInteger('seq');
            $t->string('customer', 80)->nullable();
            $t->string('mobile', 10)->nullable();
            $t->string('doctor', 80)->nullable();
            $t->string('pay', 5);
            $t->decimal('discount', 5, 2)->default(0);
            $t->decimal('total', 12, 2);
            $t->json('lines');   // what was sold, as it was then
            $t->timestamps();
            $t->unique(['store_id', 'fy', 'seq']);
            $t->index(['store_id', 'created_at']);
        });
        Schema::table('stores', fn (Blueprint $t) => $t->string('gstin', 15)->nullable());
    }

    public function down(): void
    {
        Schema::dropIfExists('store_bills');
        Schema::table('stores', fn (Blueprint $t) => $t->dropColumn('gstin'));
        Schema::table('store_products', fn (Blueprint $t) => $t->dropColumn(['qty', 'low_at', 'batch', 'expiry', 'barcode', 'gst_rate', 'hsn', 'on_website']));
    }
};
