<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->longText('value')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('group', 40)->default('general')->index();
            $table->timestamps();
        });

        Schema::create('analytics_events', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 80)->index();
            $table->string('event_type', 30)->index(); // pageview | click
            $table->string('element_name', 80)->nullable()->index();
            $table->string('page_url', 500);
            $table->string('referrer', 500)->nullable();
            $table->string('utm_source', 120)->nullable()->index();
            $table->string('utm_medium', 120)->nullable();
            $table->string('utm_campaign', 120)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('device', 40)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('seo_pages', function (Blueprint $table) {
            $table->id();
            $table->string('page_key', 80)->unique();
            $table->string('page_path', 255);
            $table->string('meta_title', 255);
            $table->text('meta_description')->nullable();
            $table->string('og_image', 500)->nullable();
            $table->string('canonical_url', 500)->nullable();
            $table->longText('schema_json')->nullable();
            $table->timestamps();
        });

        Schema::create('pseo_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 180)->unique();
            $table->string('city', 100);
            $table->string('industry', 120);
            $table->string('headline', 255);
            $table->text('subheadline')->nullable();
            $table->string('meta_title', 255)->nullable();
            $table->text('meta_description')->nullable();
            $table->json('highlights')->nullable();
            $table->string('status', 20)->default('published')->index();
            $table->timestamps();
        });

        Schema::create('blogs', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('slug', 180)->unique();
            $table->string('category', 80)->default('Engineering');
            $table->text('excerpt')->nullable();
            $table->longText('content');
            $table->string('featured_image', 500)->nullable();
            $table->string('meta_title', 255)->nullable();
            $table->text('meta_description')->nullable();
            $table->json('faq_json')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('category', 60)->default('Outreach');
            $table->text('body');
            $table->unsignedInteger('click_count')->default(0);
            $table->timestamps();
        });

        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('subject', 255);
            $table->longText('html_body');
            $table->timestamps();
        });

        Schema::create('email_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->nullable();
            $table->string('email', 190)->unique();
            $table->string('phone', 30)->nullable();
            $table->string('source', 60)->default('manual');
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_subscribers');
        Schema::dropIfExists('email_templates');
        Schema::dropIfExists('whatsapp_templates');
        Schema::dropIfExists('blogs');
        Schema::dropIfExists('pseo_pages');
        Schema::dropIfExists('seo_pages');
        Schema::dropIfExists('analytics_events');
        Schema::dropIfExists('marketing_settings');
    }
};

