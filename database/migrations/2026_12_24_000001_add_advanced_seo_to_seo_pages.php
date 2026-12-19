<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('seo_pages', function (Blueprint $table) {
            $table->string('focus_keyword', 120)->nullable();
            $table->string('og_title', 255)->nullable();
            $table->text('og_description')->nullable();
            $table->string('twitter_card', 30)->default('summary_large_image');
            $table->boolean('noindex')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('seo_pages', function (Blueprint $table) {
            $table->dropColumn(['focus_keyword', 'og_title', 'og_description', 'twitter_card', 'noindex']);
        });
    }
};
