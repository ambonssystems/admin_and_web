<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $t) {
            $t->string('drug_licence_doc')->nullable();       // private disk; shown on the store site with a watermark
            $t->string('pharmacy_licence_doc')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stores', fn (Blueprint $t) => $t->dropColumn(['drug_licence_doc', 'pharmacy_licence_doc']));
    }
};
