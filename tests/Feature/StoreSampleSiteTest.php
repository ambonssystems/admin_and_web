<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Services\StoreLifecycle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreSampleSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.base_domain' => 'ambons.test', 'app.store_urls' => 'subdomain']);
    }

    private function store(array $o = []): Store
    {
        static $n = 0; $n++;

        return Store::create($o + ['store_name' => 'Baba Store', 'owner_name' => 'Owner', 'mobile' => '96543' . str_pad((string) $n, 5, '0', STR_PAD_LEFT), 'email' => "bs$n@example.com", 'city' => 'Lucknow', 'status' => 'pending', 'setup_done_at' => now()]);
    }

    public function test_the_address_comes_from_the_store_name_and_is_unique_and_never_reserved(): void
    {
        $a = $this->store(); StoreLifecycle::assignSubdomain($a);
        $b = $this->store(); StoreLifecycle::assignSubdomain($b);
        $c = $this->store(['store_name' => 'Admin']); StoreLifecycle::assignSubdomain($c);
        $d = $this->store(['store_name' => 'आयुष']); StoreLifecycle::assignSubdomain($d);
        $this->assertSame('baba-store', $a->fresh()->subdomain);
        $this->assertSame('baba-store-2', $b->fresh()->subdomain);
        $this->assertSame('admin-2', $c->fresh()->subdomain);
        $this->assertMatchesRegularExpression('/^[a-z0-9][a-z0-9-]{1,28}[a-z0-9]$/', $d->fresh()->subdomain);
        StoreLifecycle::assignSubdomain($a);   // a second call keeps the first address
        $this->assertSame('baba-store', $a->fresh()->subdomain);
    }

    public function test_a_new_store_site_opens_at_once_with_only_its_own_details(): void
    {
        $s = $this->store(['store_name' => 'Baba Store', 'store_address' => '12 Park Road, Hazratganj', 'licence_holder' => 'R. Singh', 'pharmacist_name' => 'Asha Rao', 'drug_licence_no' => 'UP-LKO-20B-1234']);
        StoreLifecycle::assignSubdomain($s);
        $html = $this->get('http://baba-store.ambons.test/')->assertOk()->getContent();
        foreach (['Baba Store', '12 Park Road, Hazratganj', 'R. Singh', 'Asha Rao', 'UP-LKO-20B-1234', 'const url=location.origin'] as $needle) $this->assertStringContainsString($needle, $html, $needle);
        foreach (['Dolo 650', '09AAAAA0000A1Z5', 'Kapoorthala', 'Since 2011', 'UP-LKO-20B-0000', 'Sample website made by', 'claude.ai/artifact'] as $sample) {
            $this->assertStringNotContainsString($sample, $html, $sample);
        }
        preg_match('#<script id="store-data" type="application/json">(.*?)</script>#s', $html, $m);
        $d = json_decode($m[1], true);
        $this->assertSame([], $d['stock']);
        foreach (['en', 'hi'] as $l) { $this->assertSame('', $d[$l]['timings']); $this->assertSame([], $d[$l]['terms']); }
        $this->assertSame('', $d['common']['gstin']);
    }

    public function test_store_text_cannot_break_out_of_the_page_data(): void
    {
        $s = $this->store(['store_name' => 'X</script><script>alert(1)</script>']);
        StoreLifecycle::assignSubdomain($s);
        $html = $this->get('http://' . $s->fresh()->subdomain . '.ambons.test/')->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    public function test_dashboard_links_to_the_site_and_shows_the_guide(): void
    {
        $s = $this->store(); StoreLifecycle::assignSubdomain($s);
        $r = $this->withSession(['store_id' => $s->id])->get('http://ambons.test/store/dashboard')->assertOk();
        $r->assertSee('How your website gets built')->assertSee('You are here');
        $r->assertDontSee('preview only')->assertDontSee('The website builder will appear here');
        $r = $this->get('http://ambons.test/store/setup')->assertOk();   // website and QR are under Edit store
        $r->assertSee('Open website')->assertSee('Copy link')->assertSee('baba-store.ambons.com');
        $r->assertDontSee('preview only')->assertDontSee('The website builder will appear here');
    }

    public function test_navbar_shows_one_login_for_visitors_and_one_logout_for_a_store_user(): void
    {
        $this->get('http://ambons.test/')->assertSee('>Login<', false)->assertDontSee('Log out');
        $this->get('http://ambons.test/login')->assertOk();

        $s = $this->store(); StoreLifecycle::assignSubdomain($s);
        $r = $this->withSession(['store_id' => $s->id])->get('http://ambons.test/store/dashboard')->assertOk();
        $html = $r->getContent();
        $r->assertDontSee('>Login<', false);
        $this->assertGreaterThan(0, substr_count($html, 'Log out'));
        $this->assertSame(substr_count($html, '/partner/logout'), substr_count($html, 'Log out'));   // only the navbar ones: none left in the page body
        $this->assertStringNotContainsString('Customer login', $html);
    }

    public function test_running_trial_shows_one_card_with_countdown_warning_and_preview(): void
    {
        $plan = \App\Models\Plan::where('is_trial', true)->firstOrFail();
        $s = $this->store(); StoreLifecycle::assignSubdomain($s);
        $this->assertNull(StoreLifecycle::startTrial($s, 'DL-12345', 'babatrial'));
        $end = now()->addDays(20)->addHours(5)->addMinutes(30);
        $s->update(['trial_ends_at' => $end, 'trial_started_at' => $end->copy()->subWeeks(3)]);
        $r = $this->withSession(['store_id' => $s->id])->get('http://ambons.test/store/dashboard')->assertOk();
        $r->assertSee('Your free trial is running')->assertSee('Your 3 weeks free trial is on')->assertSee('20 days 5 hours')->assertSee('Your data is kept')
            ->assertSee('babatrial.ambons.com')->assertSee('Copy')->assertSee('Live preview')->assertSee('href="https://babatrial.ambons.com"', false)
            ->assertDontSee('preview only')->assertDontSee('View my website');   // one card, no second link row
        $this->assertSame(1, substr_count($r->getContent(), 'Live preview'));
    }

    public function test_trial_length_comes_from_admin_and_go_live_lists_only_our_plans(): void
    {
        $trial = \App\Models\Plan::where('is_trial', true)->firstOrFail();
        $this->assertSame('1 week', $trial->trialLabel());
        $body = ['name' => $trial->name, 'product' => 'medical-store', 'price' => 0, 'billing' => 'yearly', 'is_trial' => true, 'is_active' => true, 'trial_weeks' => 2, 'trial_days' => 2, 'trial_hours' => 3, 'features' => []];
        $admin = $this->withSession(['ambons_admin_logged_in' => true]);
        $admin->putJson("/api/admin/plans/{$trial->id}", ['trial_weeks' => 0, 'trial_days' => 0, 'trial_hours' => 0] + $body)->assertStatus(422);
        $admin->putJson("/api/admin/plans/{$trial->id}", ['trial_days' => 31] + $body)->assertStatus(422);
        $admin->putJson("/api/admin/plans/{$trial->id}", $body)->assertOk();
        $this->assertSame('2 weeks 2 days 3 hours', $trial->fresh()->trialLabel());

        $s = $this->store(); StoreLifecycle::assignSubdomain($s);
        $before = now();
        $this->assertNull(StoreLifecycle::startTrial($s, 'DL-77777', 'babatwo'));
        $hours = (int) round($s->fresh()->trial_started_at->diffInHours($s->fresh()->trial_ends_at, true));
        $this->assertSame(14 * 24 + 2 * 24 + 3, $hours);   // the new admin value, not 1 week

        $r = $this->withSession(['store_id' => $s->id])->get('http://ambons.test/store/dashboard')->assertOk();
        $r->assertSee('Your 2 weeks 2 days 3 hours free trial is on');
        foreach (['>Pro<', '₹499', '₹4,999'] as $old) $r->assertDontSee($old, false);
        foreach (['Basic', 'Starter', 'Gold', 'Platinum', 'Enterprise', 'Contact our team', 'Price coming soon'] as $new) $r->assertSee($new);

        $p = \App\Models\Plan::where('name', 'Starter')->first();
        $this->assertSame('This plan is not available.', StoreLifecycle::choosePlan($s->fresh(), $p));   // no price set yet
        $p->update(['price' => 999]);
        $this->assertNull(StoreLifecycle::choosePlan($s->fresh(), $p->fresh()));
    }

    public function test_a_partner_gets_the_same_single_logout_and_login_sends_signed_in_users_home(): void
    {
        $p = \App\Models\Partner::create(['public_token' => str_repeat('c', 40), 'name' => 'P', 'mobile' => '9899900088', 'email' => 'pn@example.com', 'state' => 'Karnataka', 'district' => 'Bengaluru Urban', 'km_range' => 10, 'id_type' => 'aadhaar', 'status' => 'approved']);
        \App\Services\PartnerTerms::record($p, request());
        $r = $this->withSession(['partner_id' => $p->id])->get('http://ambons.test/partner/account')->assertOk();
        $html = $r->getContent();
        $r->assertDontSee('>Login<', false);
        $this->assertGreaterThan(0, substr_count($html, 'Log out'));
        $this->assertSame(substr_count($html, '/partner/logout'), substr_count($html, 'Log out'));   // navbar only (desktop bar + mobile menu), none in the page
        $this->withSession(['partner_id' => $p->id])->get('http://ambons.test/login')->assertRedirect(route('partner.account'));

        $s = $this->store(); StoreLifecycle::assignSubdomain($s);
        $this->flushSession();
        $this->withSession(['store_id' => $s->id])->get('http://ambons.test/login')->assertRedirect(route('store.dashboard'));
    }
}
