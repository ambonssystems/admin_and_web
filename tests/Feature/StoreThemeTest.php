<?php

namespace Tests\Feature;

use App\Models\DemoProduct;
use App\Models\DemoTheme;
use App\Models\Plan;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class StoreThemeTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.base_domain' => 'ambons.test']);
        $this->dir = storage_path('app/demo-themes/medical-store/zz-test-theme');
        File::ensureDirectoryExists($this->dir);
        File::put($this->dir . '/a.css', 'body{color:red}');
        File::put($this->dir . '/index.html', '<html><head><link href="a.css" rel="stylesheet"></head><body>Hello {{store_name}}</body></html>');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_a_store_previews_and_applies_a_free_theme_but_not_a_paid_one(): void
    {
        $product = DemoProduct::firstOrCreate(['slug' => 'medical-store'], ['name' => 'Medical store']);
        $theme = DemoTheme::create(['demo_product_id' => $product->id, 'slug' => 'zz-test-theme', 'name' => 'ZZ', 'source' => 'upload', 'folder' => 'zz-test-theme',
            'preview_url' => '/demo-themes/medical-store/zz-test-theme/', 'price' => 500, 'position' => 9]);
        $s = Store::create(['store_name' => 'A <b> Store', 'owner_name' => 'O', 'mobile' => '9765400020', 'email' => 't@example.com', 'city' => 'Pune', 'status' => 'approved',
            'site_status' => 'live', 'subdomain' => 'themeshop', 'plan_id' => Plan::where('name', 'Basic')->value('id'), 'plan_ends_at' => now()->addMonth(), 'setup_done_at' => now()]);
        $as = fn () => $this->withSession(['store_id' => $s->id]);

        $preview = $as()->get("http://ambons.test/store/themes/preview/{$theme->id}")->assertOk()
            ->assertSee('Hello A &lt;b&gt; Store', false)->assertSee('href="/demo-themes/medical-store/zz-test-theme/a.css"', false);
        $this->assertStringContainsString('sandbox', $preview->headers->get('Content-Security-Policy'));

        $as()->post('http://ambons.test/store/themes', ['theme_id' => $theme->id])->assertSessionHas('error');
        $this->assertNull($s->fresh()->theme_id);
        $theme->update(['price' => 0]);   // a price of 0 is "not announced", not free
        $as()->post('http://ambons.test/store/themes', ['theme_id' => $theme->id])->assertSessionHas('error');
        $this->assertNull($s->fresh()->theme_id);

        // theme code has no public link, and the preview carries it inside the page
        File::put($this->dir . '/core.js', 'window.zz="src=\'x\'";');
        File::put($this->dir . '/index.html', '<html><head><link href="a.css" rel="stylesheet"><script src="core.js"></script></head><body>Hello {{store_name}}</body></html>');
        $as()->get("http://ambons.test/store/themes/preview/{$theme->id}")->assertSee('<script>window.zz=', false)->assertDontSee('core.js"', false);
        foreach (['', 'index.html', 'core.js'] as $p) $this->get('http://ambons.test/demo-themes/medical-store/zz-test-theme/' . $p)->assertNotFound();

        // only the demo store may apply any theme; a plan test user is is_demo too and may not
        $s->update(['is_demo' => true]);
        $as()->post('http://ambons.test/store/themes', ['theme_id' => $theme->id])->assertSessionHas('error');
        Store::where('subdomain', 'medicalstore')->delete();
        $s->update(['subdomain' => 'medicalstore']);
        $as()->post('http://ambons.test/store/themes', ['theme_id' => $theme->id])->assertSessionHas('notice');
        $this->assertSame($theme->id, (int) $s->fresh()->theme_id);
        $s->update(['is_demo' => false, 'subdomain' => 'themeshop']);
        $this->get('http://themeshop.ambons.test/core.js')->assertNotFound();
        $this->get('http://themeshop.ambons.test/')->assertOk()->assertSee('Hello A &lt;b&gt; Store', false);
        $this->assertStringStartsWith('text/css', $this->get('http://themeshop.ambons.test/a.css')->assertOk()->headers->get('Content-Type'));
    }
}
