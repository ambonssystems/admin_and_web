<?php

use App\Models\MarketingSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('demo_products', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name', 80);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('demo_themes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demo_product_id')->constrained('demo_products')->cascadeOnDelete();
            $table->string('slug', 60);
            $table->string('name', 80);
            $table->string('source', 10)->default('upload');       // legacy = static folder in store-demo/, upload = zip in storage/app/demo-themes
            $table->string('folder', 120)->nullable();
            $table->string('preview_url', 300);
            $table->string('thumbnail', 300)->nullable();
            $table->json('palette')->nullable();                    // the theme's own default palette
            $table->json('palette_override')->nullable();           // admin override (null = use the theme default)
            $table->boolean('is_enabled')->default(true);
            $table->boolean('is_default')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['demo_product_id', 'slug']);
        });

        $now = now();
        $pid = DB::table('demo_products')->insertGetId(['slug' => 'medical-store', 'name' => 'Medical store', 'position' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        $calm = ['blue' => '#2c7a8c', 'blue_ink' => '#ffffff', 'blue_text' => '#2c7a8c', 'paper' => '#ffffff', 'ink' => '#13232b', 'mute' => '#526570', 'lav' => '#e9f3f5', 'line' => '#d2e3e7', 'night' => '#13232b', 'footer_ink' => '#e6f1f3'];

        // The old single colour picker saved one hex; carry it over as this theme's override.
        $override = null;
        $old = MarketingSetting::getVal('store_demo_primary', '');
        if ($old && preg_match('/^#[0-9a-f]{6}$/i', $old)) {
            $override = array_merge($calm, ['blue' => $old, 'blue_text' => $old]);
        }
        DB::table('demo_themes')->insert([
            'demo_product_id' => $pid, 'slug' => 'demo-store', 'name' => 'Demo store', 'source' => 'legacy', 'folder' => 'demo-store',
            'preview_url' => '/store-demo/demo-store/', 'palette' => json_encode($calm), 'palette_override' => $override ? json_encode($override) : null,
            'is_enabled' => true, 'is_default' => true, 'position' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        MarketingSetting::where('key', 'store_demo_primary')->delete();
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_themes');
        Schema::dropIfExists('demo_products');
    }
};
