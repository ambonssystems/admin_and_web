<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('store_qrs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('code', 16)->unique();                       // the random part of /q/{code}
            $t->boolean('is_active')->default(true);                // admin can switch a QR off
            $t->unsignedInteger('scans')->default(0);
            $t->timestamp('last_scan_at')->nullable();
            $t->timestamps();
        });
        Schema::create('store_qr_scans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_qr_id')->constrained('store_qrs')->cascadeOnDelete();
            $t->string('visitor', 16);                              // short hash, never the raw IP
            $t->timestamp('created_at')->useCurrent();
            $t->index(['store_qr_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_qr_scans');
        Schema::dropIfExists('store_qrs');
    }
};
