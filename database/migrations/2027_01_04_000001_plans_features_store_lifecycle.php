<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('features', function (Blueprint $t) {
            $t->id();
            $t->string('key', 60)->unique();
            $t->string('name', 120);
            $t->string('description', 300)->nullable();
            $t->string('type', 10)->default('bool');     // bool = on/off, limit = a number (empty = unlimited)
            $t->string('unit', 30)->nullable();           // e.g. products, photos
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('product', 40)->default('medical-store');
            $t->string('name', 120);
            $t->decimal('price', 10, 2)->default(0);
            $t->string('billing', 10)->default('yearly');   // monthly | yearly (a trial has no billing)
            $t->decimal('setup_fee', 10, 2)->default(0);
            $t->unsignedTinyInteger('trial_weeks')->default(0);
            $t->boolean('is_trial')->default(false);
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->string('badge', 40)->nullable();
            $t->timestamps();
        });
        Schema::create('plan_features', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $t->foreignId('feature_id')->constrained()->cascadeOnDelete();
            $t->boolean('enabled')->default(false);
            $t->unsignedInteger('limit_value')->nullable();   // null = unlimited (limit features only)
            $t->unique(['plan_id', 'feature_id']);
        });
        Schema::table('stores', function (Blueprint $t) {
            $t->foreignId('plan_id')->nullable();
            $t->foreignId('selected_plan_id')->nullable();
            $t->foreignId('referred_partner_id')->nullable();
            $t->string('drug_licence_no', 40)->nullable()->unique();
            $t->string('subdomain', 40)->nullable()->unique();
            $t->string('site_status', 20)->default('none');        // none | trial | payment_pending | fsda_review | live | paused
            $t->timestamp('trial_started_at')->nullable();
            $t->timestamp('trial_ends_at')->nullable();
            $t->unsignedTinyInteger('trial_reminders')->default(0); // bit 1 = 1 week left, bit 2 = 1 day left
            $t->timestamp('paused_at')->nullable();
            $t->timestamp('data_delete_at')->nullable();
            $t->timestamp('data_deleted_at')->nullable();
            $t->string('payment_ref', 20)->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->text('fsda_note')->nullable();
        });

        $now = now();
        $features = [
            ['website_builder', 'Website builder', 'Build and edit the store website.', 'bool', null],
            ['preview', 'Preview site', 'Share a preview link before going live.', 'bool', null],
            ['ambons_subdomain', 'Ambons subdomain', 'yourstore.ambons.com address.', 'bool', null],
            ['custom_domain', 'Custom domain', 'Use your own domain name.', 'bool', null],
            ['max_products', 'Medicines listed', 'How many items the store can list.', 'limit', 'items'],
            ['max_photos', 'Photos', 'How many photos the store can upload.', 'limit', 'photos'],
            ['whatsapp_button', 'WhatsApp button', 'Chat button on the store website.', 'bool', null],
            ['hindi_language', 'Hindi language', 'Show the website in Hindi as well.', 'bool', null],
            ['analytics', 'Visitor analytics', 'See visits to the store website.', 'bool', null],
            ['remove_branding', 'Remove Ambons branding', 'Hide the "made by Ambons" line.', 'bool', null],
        ];
        foreach ($features as $i => [$k, $n, $d, $ty, $u]) {
            DB::table('features')->insert(['key' => $k, 'name' => $n, 'description' => $d, 'type' => $ty, 'unit' => $u, 'sort_order' => $i + 1, 'created_at' => $now, 'updated_at' => $now]);
        }
        $fid = DB::table('features')->pluck('id', 'key');
        // sample plans: edit the prices in Admin > Plans
        $plans = [
            ['Free trial', 0, 'yearly', 0, 3, true, 1, 'Free trial', ['website_builder' => 1, 'preview' => 1, 'ambons_subdomain' => 1, 'max_products' => [1, 50], 'max_photos' => [1, 20]]],
            ['Starter', 499, 'monthly', 0, 0, false, 2, null, ['website_builder' => 1, 'preview' => 1, 'ambons_subdomain' => 1, 'whatsapp_button' => 1, 'max_products' => [1, 300], 'max_photos' => [1, 100]]],
            ['Pro', 4999, 'yearly', 999, 0, false, 3, 'Most popular', ['website_builder' => 1, 'preview' => 1, 'ambons_subdomain' => 1, 'custom_domain' => 1, 'whatsapp_button' => 1, 'hindi_language' => 1, 'analytics' => 1, 'remove_branding' => 1, 'max_products' => [1, null], 'max_photos' => [1, null]]],
        ];
        foreach ($plans as [$name, $price, $bill, $setup, $weeks, $trial, $sort, $badge, $feat]) {
            $pid = DB::table('plans')->insertGetId(['product' => 'medical-store', 'name' => $trial ? 'Free trial – 3 weeks' : $name, 'price' => $price, 'billing' => $bill, 'setup_fee' => $setup, 'trial_weeks' => $weeks, 'is_trial' => $trial, 'is_active' => true, 'sort_order' => $sort, 'badge' => $badge, 'created_at' => $now, 'updated_at' => $now]);
            foreach ($fid as $key => $id) {
                $v = $feat[$key] ?? 0;
                DB::table('plan_features')->insert(['plan_id' => $pid, 'feature_id' => $id, 'enabled' => (bool) $v, 'limit_value' => is_array($v) ? $v[1] : null]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $t) {
            $t->dropColumn(['plan_id', 'selected_plan_id', 'referred_partner_id', 'drug_licence_no', 'subdomain', 'site_status', 'trial_started_at', 'trial_ends_at', 'trial_reminders', 'paused_at', 'data_delete_at', 'data_deleted_at', 'payment_ref', 'paid_at', 'fsda_note']);
        });
        Schema::dropIfExists('plan_features');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('features');
    }
};
