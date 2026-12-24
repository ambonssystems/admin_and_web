<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreAdminAddressTest extends TestCase
{
    use RefreshDatabase;

    private function store(array $o = []): Store
    {
        static $n = 0; $n++;

        return Store::create($o + ['store_name' => "Shop $n", 'owner_name' => 'Owner', 'mobile' => '91234' . str_pad((string) $n, 5, '0', STR_PAD_LEFT), 'email' => "a$n@example.com", 'city' => 'Pune',
            'status' => 'approved', 'site_status' => 'live', 'subdomain' => "shop$n", 'setup_done_at' => now(), 'plan_id' => Plan::where('name', 'Platinum')->value('id')]);
    }

    public function test_admin_opens_on_the_store_address_for_that_store_only(): void
    {
        config(['app.base_domain' => 'ambons.test']);
        $mine = $this->store(['custom_domain' => 'mine.in']);
        $other = $this->store();
        foreach (["http://ambons.test/s/$mine->subdomain/admin", 'http://mine.in/admin'] as $url) {
            $this->get($url)->assertOk()->assertSee($mine->store_name)->assertDontSee('New here?');
        }
        $this->postJson('http://mine.in/login/code', ['identifier' => $other->email])->assertForbidden();
        $this->postJson('http://mine.in/login/code', ['identifier' => $mine->email])->assertOk();
        $this->withSession(['store_id' => $mine->id])->get('http://mine.in/store/dashboard')->assertOk()->assertSee('Your admin address');
    }

    public function test_owner_can_rename_admin(): void
    {
        config(['app.base_domain' => 'ambons.test']);
        $s = $this->store();
        $this->withSession(['store_id' => $s->id])->post('/store/admin-address', ['admin_slug' => 'licence'])->assertSessionHasErrors('admin_slug');
        $this->withSession(['store_id' => $s->id])->post('/store/admin-address', ['admin_slug' => 'My-Office'])->assertSessionHasNoErrors();
        $this->flushSession();
        $this->get("http://ambons.test/s/$s->subdomain/my-office")->assertOk()->assertSee($s->store_name);
        $this->get("http://ambons.test/s/$s->subdomain/admin")->assertNotFound();
    }

    public function test_plan_locks_features(): void
    {
        $basic = $this->store(['plan_id' => Plan::where('name', 'Basic')->value('id')]);
        $this->withSession(['store_id' => $basic->id])->get('/store/app')->assertRedirect(route('store.dashboard'));
        $this->withSession(['store_id' => $basic->id])->get('/store/stock/export')->assertForbidden();
        $this->withSession(['store_id' => $basic->id])->get('/store/stock')->assertOk()->assertDontSee('Import Excel')->assertSee('Not in your plan');
        $gold = $this->store(['plan_id' => Plan::where('name', 'Platinum')->value('id')]);
        $this->withSession(['store_id' => $gold->id])->get('/store/stock')->assertOk()->assertSee('Import Excel');
        $this->withSession(['store_id' => $gold->id])->get('/store/app')->assertOk();
    }
}
