<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->string('visitor_id', 64)->unique(); // first-party cookie id (only after consent)
            $table->timestamp('first_seen')->nullable();
            $table->timestamp('last_seen')->nullable()->index();
            $table->unsignedInteger('visits')->default(1); // sessions
            $table->string('city', 100)->nullable()->index();
            $table->string('region', 100)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('device_type', 20)->nullable()->index();
            $table->string('os', 40)->nullable();
            $table->string('browser', 40)->nullable();
            $table->string('screen', 20)->nullable();
            $table->string('language', 20)->nullable();
            $table->string('landing_page', 500)->nullable();
            $table->string('first_referrer', 500)->nullable();
            $table->string('utm_source', 120)->nullable()->index();
            $table->string('utm_medium', 120)->nullable();
            $table->string('utm_campaign', 120)->nullable();
            $table->boolean('has_lead')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('visitor_leads', function (Blueprint $table) {
            $table->id();
            $table->string('visitor_id', 64)->index();
            $table->string('lead_type', 20); // partner | chat
            $table->unsignedBigInteger('lead_id');
            $table->string('label', 160)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::table('analytics_events', function (Blueprint $table) {
            $table->string('visitor_id', 64)->nullable()->index();
            $table->string('region', 100)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('os', 40)->nullable();
            $table->string('browser', 40)->nullable();
            $table->string('screen', 20)->nullable();
            $table->string('language', 20)->nullable();
            $table->boolean('consent')->default(false);
            $table->unsignedInteger('duration')->nullable(); // seconds on page (page_exit)
            $table->unsignedTinyInteger('scroll_depth')->nullable(); // percent
            $table->string('target', 500)->nullable(); // click target / form / section
        });
    }

    public function down(): void
    {
        Schema::table('analytics_events', function (Blueprint $table) {
            $table->dropColumn(['visitor_id', 'region', 'country', 'os', 'browser', 'screen', 'language', 'consent', 'duration', 'scroll_depth', 'target']);
        });
        Schema::dropIfExists('visitor_leads');
        Schema::dropIfExists('visitors');
    }
};
