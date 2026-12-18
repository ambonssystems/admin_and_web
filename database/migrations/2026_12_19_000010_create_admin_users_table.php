<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('admin_users')) {
            Schema::create('admin_users', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->default('Ambons Admin');
                $table->string('email', 180)->unique();
                $table->string('password');
                $table->string('phone', 40)->nullable();
                $table->string('role', 80)->default('Super Admin');
                $table->text('bio')->nullable();
                $table->string('avatar_path', 500)->nullable();
                $table->timestamp('last_login_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_users');
    }
};

