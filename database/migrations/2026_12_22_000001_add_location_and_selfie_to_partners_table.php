<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    // All nullable so existing applications keep working.
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->float('loc_accuracy')->nullable(); // metres
            $table->timestamp('loc_at')->nullable();
            $table->string('selfie_file_path', 500)->nullable(); // private disk path
            $table->decimal('selfie_lat', 10, 7)->nullable();
            $table->decimal('selfie_lng', 10, 7)->nullable();
            $table->float('selfie_accuracy')->nullable();
            $table->timestamp('selfie_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'loc_accuracy', 'loc_at', 'selfie_file_path', 'selfie_lat', 'selfie_lng', 'selfie_accuracy', 'selfie_at']);
        });
    }
};
