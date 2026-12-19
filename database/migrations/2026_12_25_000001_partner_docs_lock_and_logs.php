<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            // id_file_path = Aadhaar front, dl_file_path = Driving Licence front (existing columns)
            $table->string('aadhaar_back_path', 500)->nullable();
            $table->string('dl_back_path', 500)->nullable();
            $table->boolean('is_locked')->default(false)->index();
            $table->text('lock_note')->nullable();
            $table->timestamp('locked_at')->nullable();
        });

        Schema::create('partner_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('partner_id')->index(); // no FK: the log outlives a deleted partner
            $table->string('partner_name', 120)->nullable();
            $table->string('action', 20); // created | approved | rejected | locked | unlocked | edited | deleted
            $table->text('note')->nullable();
            $table->string('admin_name', 120)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_logs');
        Schema::table('partners', function (Blueprint $table) {
            $table->dropColumn(['aadhaar_back_path', 'dl_back_path', 'is_locked', 'lock_note', 'locked_at']);
        });
    }
};
