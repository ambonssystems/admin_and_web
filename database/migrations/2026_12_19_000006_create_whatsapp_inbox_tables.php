<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('whatsapp_conversations')) {
            Schema::create('whatsapp_conversations', function (Blueprint $table) {
                $table->id();
                $table->string('phone', 32)->unique();
                $table->string('contact_name', 160)->default('WhatsApp Visitor');
                $table->string('status', 24)->default('open'); // open | bot_handled | resolved
                $table->unsignedInteger('unread_count')->default(0);
                $table->text('last_message_preview')->nullable();
                $table->timestamp('last_message_at')->nullable()->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('whatsapp_messages')) {
            Schema::create('whatsapp_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('conversation_id')->constrained('whatsapp_conversations')->cascadeOnDelete();
                $table->string('direction', 16)->default('inbound'); // inbound | outbound
                $table->string('sender_type', 16)->default('customer'); // customer | admin | bot
                $table->text('body');
                $table->string('wa_message_id', 120)->nullable()->index();
                $table->string('delivery_status', 24)->default('delivered'); // sent | delivered | read | local
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('whatsapp_auto_replies')) {
            Schema::create('whatsapp_auto_replies', function (Blueprint $table) {
                $table->id();
                $table->string('keyword', 160); // comma-separated keywords or "*" for 24/7 default fallback
                $table->text('reply_text');
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
        Schema::dropIfExists('whatsapp_conversations');
        Schema::dropIfExists('whatsapp_auto_replies');
    }
};

