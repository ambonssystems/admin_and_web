<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Services\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantSubdomainTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.base_domain' => 'ambons.test']);
    }

    private function store(array $o = []): Store
    {
        static $n = 0; $n++;

        return Store::create($o + ['store_name' => "Shop $n", 'owner_name' => 'Owner', 'mobile' => '98765' . str_pad((string) $n, 5, '0', STR_PAD_LEFT), 'email' => "o$n@example.com", 'city' => 'Pune', 'status' => 'pending']);
    }

    public function test_only_the_checking_domain_lists_every_open_website(): void
    {
        config(['app.site_index_host' => 'check.in']);
        $this->store(['subdomain' => 'openshop', 'site_status' => 'trial']);
        $this->store(['subdomain' => 'shutshop', 'site_status' => 'paused']);
        $this->get('http://check.in/websites')->assertOk()->assertSee('/s/openshop', false)->assertDontSee('/s/shutshop', false)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('http://check.in/s/openshop')->assertOk();
        $this->get('http://ambons.test/websites')->assertNotFound();
    }

    public function test_label_parsing(): void
    {
        $this->assertNull(Tenancy::label('ambons.test'));
        $this->assertNull(Tenancy::label('www.ambons.test'));
        $this->assertNull(Tenancy::label('ambons.in'));            // another domain: not ours to judge
        $this->assertNull(Tenancy::label('evilambons.test'));      // must be a real subdomain, not a suffix match
        $this->assertSame('shop1', Tenancy::label('Shop1.ambons.test.'));
        $this->assertSame('', Tenancy::label('a.b.ambons.test'));  // multi-level can never be a store
        $this->assertSame('', Tenancy::label('x.ambons.test'));    // too short to be a valid store address
    }

    public function test_store_with_a_subdomain_opens_its_own_site(): void
    {
        $this->store(['subdomain' => 'shopone', 'site_status' => 'trial']);
        $this->get('http://shopone.ambons.test/')->assertOk()->assertSee('store-profile', false);
    }

    public function test_unknown_subdomain_is_404(): void
    {
        $this->get('http://nobody.ambons.test/')->assertNotFound();
        $this->get('http://a.b.ambons.test/')->assertNotFound();
    }

    public function test_signed_up_store_without_a_subdomain_gets_no_site(): void
    {
        $this->store(['store_name' => 'Pending Pharmacy']);   // signed up, has not created the store yet
        $this->get('http://pendingpharmacy.ambons.test/')->assertNotFound();
    }

    public function test_paused_deleted_or_rejected_store_is_404(): void
    {
        $this->store(['subdomain' => 'pausedshop', 'site_status' => 'paused']);
        $this->store(['subdomain' => 'rejectedshop', 'site_status' => 'fsda_rejected']);
        $this->store(['subdomain' => 'goneshop', 'site_status' => 'live', 'data_deleted_at' => now()]);
        foreach (['pausedshop', 'rejectedshop', 'goneshop'] as $s) $this->get("http://$s.ambons.test/")->assertNotFound();
    }

    public function test_store_host_serves_nothing_of_ambons_and_only_reads(): void
    {
        $this->store(['subdomain' => 'shopone', 'site_status' => 'live']);
        $this->get('http://shopone.ambons.test/admin')->assertOk()->assertSee('Store admin.')->assertDontSee('New here?');   // store login only, never Ambons admin
        $this->get('http://shopone.ambons.test/signup/store')->assertNotFound();
        $this->postJson('http://shopone.ambons.test/api/admin/login', ['email' => 'a@b.co', 'password' => 'x'])->assertNotFound();
    }

    public function test_main_site_is_not_affected(): void
    {
        $this->store(['subdomain' => 'shopone', 'site_status' => 'live']);
        $this->get('http://ambons.test/')->assertOk()->assertDontSee('store-profile', false);
        $this->get('http://www.ambons.test/signup/store')->assertOk();
        $this->get('http://ambons.in/')->assertOk();
    }

    public function test_reserved_names_cannot_be_chosen_as_store_address(): void
    {
        $s = $this->store();
        foreach (['admin', 'testlive', 'ambonsmedical', 'www'] as $r) {
            $this->assertNotNull(\App\Services\StoreLifecycle::startTrial($s, 'DL-12345', $r), $r);
        }
    }
}
