<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $t) {
            $t->id();
            $t->string('store_name', 150);
            $t->string('owner_name', 120);
            $t->string('mobile', 15)->unique();
            $t->string('email', 190)->unique();
            $t->string('city', 100);
            $t->string('status', 20)->default('pending');   // pending | approved | rejected
            $t->timestamp('email_verified_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
