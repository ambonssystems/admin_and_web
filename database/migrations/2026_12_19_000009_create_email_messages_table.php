<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('email_messages')) {
            Schema::create('email_messages', function (Blueprint $table) {
                $table->id();
                $table->string('folder', 16)->default('inbox')->index(); // inbox | sent
                $table->string('from_name', 160)->nullable();
                $table->string('from_email', 190)->index();
                $table->string('to_email', 190)->nullable();
                $table->string('subject', 255);
                $table->longText('body_html');
                $table->boolean('is_read')->default(false)->index();
                $table->string('message_uid', 180)->nullable()->index();
                $table->timestamp('received_at')->nullable()->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('email_messages');
    }
};

