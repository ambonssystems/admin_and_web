<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Store;
use App\Services\StoreLifecycle;
use App\Services\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreAddressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.base_domain' => 'ambons.test', 'app.url' => 'http://ambons.test', 'app.store_urls' => 'path']);
    }

    private function store(array $extra = []): Store
    {
        return Store::create($extra + ['store_name' => 'Path Shop', 'owner_name' => 'O', 'mobile' => '9765400041', 'email' => 'path@example.com', 'city' => 'Pune', 'status' => 'approved',
            'site_status' => 'live', 'subdomain' => 'pathshop', 'plan_id' => Plan::where('name', 'Gold')->value('id'), 'plan_ends_at' => now()->addMonth(), 'setup_done_at' => now()]);
    }

    public function test_a_store_opens_under_its_path_without_session_or_cookies(): void
    {
        $s = $this->store();
        $this->assertSame('http://ambons.test/s/pathshop', Tenancy::url($s));
        $r = $this->get('http://ambons.test/s/pathshop')->assertOk()->assertSee('<base href="/s/pathshop/">', false)->assertSee('Path Shop');
        $this->assertEmpty($r->headers->getCookies());
        $this->get('http://ambons.test/s/nobody-here')->assertNotFound();
        $this->get('http://ambons.test/s/pathshop/admin')->assertOk()->assertSee('Store admin.');   // the store's own login
        $this->post('http://ambons.test/s/pathshop')->assertNotFound();
        $this->postJson('http://ambons.test/s/pathshop/licence/code', [], [])->assertNotFound();   // the X-View header is still required
        $s->update(['site_status' => 'paused']);
        $this->get('http://ambons.test/s/pathshop')->assertNotFound();
    }

    public function test_the_admin_sets_a_stores_own_domain_and_the_site_opens_there(): void
    {
        $s = $this->store();
        $this->get('http://myshop.in/')->assertOk()->assertDontSee('Path Shop');   // unknown host: the normal Ambons site
        $this->putJson("/api/admin/stores-list/{$s->id}/domain", ['domain' => 'myshop.in'])->assertUnauthorized();
        $admin = $this->withSession(['ambons_admin_logged_in' => true]);
        foreach (['ambons.test', 'x.ambons.test', 'bad domain', '<b>.in', '127.0.0.1'] as $bad) $admin->putJson("http://ambons.test/api/admin/stores-list/{$s->id}/domain", ['domain' => $bad])->assertStatus(422);
        $admin->putJson("http://ambons.test/api/admin/stores-list/{$s->id}/domain", ['domain' => 'https://www.MyShop.in/'])->assertOk();
        $this->assertSame('myshop.in', $s->fresh()->custom_domain);
        foreach (['myshop.in', 'www.myshop.in'] as $h) $this->get("http://$h/")->assertOk()->assertSee('Path Shop');
        $this->get('http://myshop.in/admin')->assertOk()->assertSee('Store admin.');

        $admin->putJson("http://ambons.test/api/admin/stores-list/{$s->id}/domain", ['domain' => ''])->assertOk();
        $this->get('http://myshop.in/')->assertDontSee('Path Shop');
    }

    public function test_a_finished_site_closes_and_a_zip_copy_is_kept(): void
    {
        Storage::fake('local');
        $s = $this->store(['site_status' => 'trial', 'plan_ends_at' => null, 'trial_ends_at' => now()->subMinute()]);
        \App\Models\StoreProduct::create(['store_id' => $s->id, 'category' => 'C', 'name' => 'Dolo', 'mrp' => 1]);
        Storage::disk('local')->put("licences/{$s->id}/a.webp", 'x');
        $this->assertTrue(StoreLifecycle::expire($s));

        $files = Storage::disk('local')->files('deleted-websites');
        $this->assertCount(1, $files);
        $zip = new \ZipArchive;
        $zip->open(Storage::disk('local')->path($files[0]));
        $this->assertStringContainsString('Dolo', $zip->getFromName('store.json'));
        $this->assertNotFalse($zip->locateName("private/licences/{$s->id}/a.webp"));
        Storage::disk('local')->assertExists("licences/{$s->id}/a.webp");   // a copy, not a move
        $this->assertSame(1, \App\Models\StoreProduct::where('store_id', $s->id)->count());
    }
}
