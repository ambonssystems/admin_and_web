<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_contents', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 40)->unique()->default('ambons');
            $table->json('seo');
            $table->json('brand');
            $table->json('hero');
            $table->json('marquee_fields');
            $table->json('services_section');
            $table->json('how_section');
            $table->json('contact_section');
            $table->json('footer_section');
            $table->json('chat_section');
            $table->timestamps();
        });

        Schema::create('chat_leads', function (Blueprint $table) {
            $table->id();
            $table->text('message');
            $table->string('status', 20)->default('new')->index();
            $table->string('visitor_ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_leads');
        Schema::dropIfExists('site_contents');
    }
};

