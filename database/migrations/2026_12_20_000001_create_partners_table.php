<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('partners')) {
            Schema::create('partners', function (Blueprint $table) {
                $table->id();
                $table->string('public_token', 64)->unique();
                $table->string('name', 120);
                $table->string('mobile', 15)->index();
                $table->string('state', 80);
                $table->string('district', 80);
                $table->unsignedSmallInteger('km_range');
                $table->string('id_type', 20); // aadhaar | driving_licence
                $table->string('id_file_path', 500); // private disk path (never public)
                $table->string('id_original_name', 255)->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected
                $table->text('admin_note')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('partners');
    }
};
