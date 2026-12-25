<?php

namespace Tests\Feature;

use App\Models\Feature;
use App\Models\MarketingSetting;
use App\Models\Partner;
use App\Models\Plan;
use App\Models\Store;
use App\Models\StoreQr;
use App\Services\PartnerOtp;
use App\Services\PartnerTerms;
use App\Services\StoreLifecycle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PlansTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.base_domain' => 'ambons.test']);
    }

    private function admin()
    {
        return $this->withSession(['ambons_admin_logged_in' => true]);
    }

    private function plan(string $name): Plan
    {
        return Plan::where('name', $name)->firstOrFail();
    }

    private function store(string $plan, array $o = []): Store
    {
        static $n = 0; $n++;

        return Store::create($o + ['store_name' => "Plan Shop $n", 'owner_name' => 'Owner', 'mobile' => '97654' . str_pad((string) $n, 5, '0', STR_PAD_LEFT), 'email' => "ps$n@example.com", 'city' => 'Pune',
            'status' => 'approved', 'subdomain' => "planshop$n", 'site_status' => 'live', 'plan_id' => $this->plan($plan)->id]);
    }

    public function test_each_plan_has_exactly_its_own_features_and_limits(): void
    {
        $p0 = $this->store('Basic');
        $this->assertTrue($p0->can('ambons_subdomain') && $p0->can('profile_manage') && $p0->can('qr_stand') && $p0->can('qr_tracking') && $p0->can('subdomain_login'));
        $this->assertSame(50, $p0->limit('max_products'));
        $this->assertSame(3, $p0->limit('max_themes'));
        $this->assertSame(0, $p0->limit('max_categories'));   // no categories
        $this->assertFalse($p0->can('store_admin') || $p0->can('custom_domain') || $p0->can('stock_manual') === false);

        $p1 = $this->store('Starter');
        $this->assertSame([2, 100, 3, false], [$p1->limit('max_categories'), $p1->limit('max_per_category'), $p1->limit('max_themes'), $p1->can('store_admin')]);

        $p2 = $this->store('Gold');
        $this->assertTrue($p2->can('store_admin') && $p2->can('custom_domain') && $p2->can('own_hosting') && $p2->can('stock_qr_scan') && $p2->can('stock_excel') && $p2->can('bill_small') && $p2->can('nfc_stand'));
        $this->assertSame([5, 100, 500, 3, 2], [$p2->limit('max_categories'), $p2->limit('max_per_category'), $p2->limit('max_products'), $p2->limit('max_logins'), $p2->limit('qr_a5_prints')]);
        $this->assertFalse($p2->can('pos_app') || $p2->can('godown_login') || $p2->can('bill_print_formats') || $p2->can('signature_seal') || $p2->can('excel_all'));
        $this->assertFalse($p2->can('subdomain_login'));

        $p3 = $this->store('Platinum');
        foreach (['store_admin', 'custom_domain', 'pos_app', 'godown_login', 'bill_print_formats', 'signature_seal', 'excel_all', 'bill_small', 'nfc_stand'] as $k) $this->assertTrue($p3->can($k), $k);
        $this->assertSame([5, 3], [$p3->limit('max_logins'), $p3->limit('qr_a5_prints')]);

        $e = $this->plan('Enterprise');
        $this->assertTrue($e->contact_only);
        $this->assertSame(0.0, $e->price);
        $this->assertSame('Contact our team', $e->priceText());
        $this->assertSame('Price to be announced', $this->plan('Gold')->priceText());
    }

    public function test_plans_are_not_public(): void
    {
        $this->get('/pricing')->assertNotFound();
        $this->getJson('/api/plans')->assertNotFound();
        $names = Plan::pluck('name')->all();
        $public = $this->get('/')->getContent() . $this->get('/sitemap.xml')->getContent() . $this->get('/robots.txt')->getContent() . $this->get('/login')->getContent() . $this->get('/signup')->getContent();
        foreach (['Basic', 'Starter', 'Gold', 'Platinum', 'Enterprise', 'Price to be announced', '/pricing'] as $needle) $this->assertStringNotContainsString($needle, $public, $needle);
        $this->assertNotEmpty($names);
        $this->get('/store/dashboard')->assertRedirect(route('partner.login'));
        $this->get('/partner/account')->assertRedirect(route('partner.login'));
    }

    public function test_a_store_site_sends_no_plan_name_and_no_other_plans(): void
    {
        $s = $this->store('Gold', ['subdomain' => 'planshopx']);
        $html = $this->get('http://planshopx.ambons.test/')->assertOk()->getContent();
        $this->assertStringContainsString('store-profile', $html);
        foreach (['Basic', 'Starter', 'Gold', 'Platinum', 'Enterprise', 'pos_app', 'godown_login'] as $needle) $this->assertStringNotContainsString($needle, $html, $needle);
        $this->assertStringContainsString('store_admin', $html);   // its own features only
    }

    public function test_store_owner_sees_only_his_plan_and_partner_sees_plans_without_commission(): void
    {
        $s = $this->store('Starter', ['setup_done_at' => now()]);
        $r = $this->withSession(['store_id' => $s->id])->get('/store/setup')->assertOk();   // the plan card is under Edit store
        $r->assertSee('Starter')->assertSee('Your plan')->assertSee('Themes')->assertDontSee('Play Store POS app')->assertDontSee('commission', false);

        $p = Partner::create(['public_token' => str_repeat('b', 40), 'name' => 'P', 'mobile' => '9899900077', 'email' => 'pp@example.com', 'state' => 'Karnataka', 'district' => 'Bengaluru Urban', 'km_range' => 10, 'id_type' => 'aadhaar', 'status' => 'approved']);
        PartnerTerms::record($p, request());
        $r = $this->withSession(['partner_id' => $p->id])->get('/partner/account')->assertOk();
        $r->assertSee('Basic')->assertSee('Platinum')->assertSee('Contact our team')->assertSee('Price to be announced')->assertDontSee('commission', false);

        $this->admin()->getJson('/api/admin/plans')->assertOk()->assertJsonMissingPath('stores.0.commission');
    }

    public function test_admin_can_switch_a_plan_off_and_on_and_edit_features_and_price(): void
    {
        $p = $this->plan('Gold');
        $this->admin()->putJson("/api/admin/plans/{$p->id}/active", ['is_active' => false])->assertOk();
        $this->assertFalse($p->fresh()->is_active);
        $this->assertSame('This plan is not available.', StoreLifecycle::choosePlan($this->store('Basic'), $p->fresh()));
        $this->admin()->putJson("/api/admin/plans/{$p->id}/active", ['is_active' => true])->assertOk();

        $body = ['name' => 'Gold', 'product' => 'medical-store', 'price' => 1999, 'billing' => 'yearly', 'setup_fee' => 0, 'is_active' => true, 'level' => 2, 'contact_only' => false,
            'features' => ['nfc_stand' => ['enabled' => false], 'max_logins' => ['enabled' => true, 'limit' => 4]]];
        $this->admin()->putJson("/api/admin/plans/{$p->id}", $body)->assertOk();
        $m = $p->fresh()->featureMap();
        $this->assertFalse($m['nfc_stand']['enabled']);
        $this->assertSame(4, $m['max_logins']['limit']);
        $this->assertSame('₹1,999 / year', $p->fresh()->priceText());

        $this->admin()->putJson("/api/admin/plans/{$p->id}", ['contact_only' => true, 'price' => 500] + $body)->assertOk();
        $this->assertSame(0.0, $p->fresh()->price);   // a custom plan never carries a price
        $this->assertSame(0, StoreLifecycle::choosePlan($this->store('Basic'), $p->fresh()) === null ? 1 : 0);   // and cannot be bought
    }

    public function test_plan_forms_take_only_valid_input(): void
    {
        $p = $this->plan('Basic');
        $ok = ['name' => 'Basic', 'product' => 'medical-store', 'price' => 0, 'billing' => 'yearly', 'features' => []];
        foreach ([['name' => '<script>alert(1)</script>'], ['badge' => '<b>x</b>'], ['price' => -5], ['price' => 'abc'], ['level' => 12], ['billing' => 'weekly'], ['product' => 'A B<'], ['features' => ['max_logins' => ['enabled' => true, 'limit' => -1]]]] as $bad) {
            $this->admin()->putJson("/api/admin/plans/{$p->id}", $bad + $ok)->assertStatus(422);
        }
        $this->admin()->postJson('/api/admin/plan-features', ['name' => '<img src=x>', 'type' => 'bool'])->assertStatus(422);
        $this->admin()->postJson('/api/admin/plan-features', ['name' => 'Ok', 'type' => 'limit', 'unit' => '<u>'])->assertStatus(422);
        $this->admin()->putJson('/api/admin/plans/' . $p->id . '/active', ['is_active' => 'maybe'])->assertStatus(422);
        $this->flushSession();
        $this->putJson("/api/admin/plans/{$p->id}/active", ['is_active' => false])->assertStatus(401);   // no admin session
    }

    public function test_every_store_qr_is_counted_listed_and_can_be_switched_off(): void
    {
        $s = $this->store('Basic', ['site_status' => 'fsda_review', 'plan_id' => null, 'selected_plan_id' => $this->plan('Basic')->id]);
        $this->assertNull(StoreLifecycle::approve($s));
        $qr = StoreQr::where('store_id', $s->id)->firstOrFail();   // made when the store goes live

        $this->get('/q/' . $qr->code)->assertRedirect()->assertRedirectContains('/s/' . $s->subdomain . '?')->assertRedirectContains('utm_source=qr');
        $this->get('/q/' . $qr->code)->assertRedirect();
        $this->assertSame(2, $qr->fresh()->scans);
        $this->assertSame(2, DB::table('store_qr_scans')->where('store_qr_id', $qr->id)->count());
        $this->assertStringNotContainsString('127.0.0.1', json_encode(DB::table('store_qr_scans')->get()));   // no raw IP

        $this->admin()->getJson('/api/admin/store-qrs')->assertOk()->assertJsonPath('qrs.0.scans', 2)->assertJsonPath('qrs.0.scans_7d', 2);
        $this->admin()->putJson("/api/admin/store-qrs/{$qr->id}/active", ['is_active' => false])->assertOk()->assertJsonPath('qrs.0.is_active', false);
        $this->get('/q/' . $qr->code)->assertNotFound();
        $this->assertSame(2, $qr->fresh()->scans);   // an off QR counts nothing
        $this->get('/q/' . str_repeat('z', 10))->assertNotFound();
        $this->flushSession();
        $this->getJson('/api/admin/store-qrs')->assertStatus(401);
        $this->putJson("/api/admin/store-qrs/{$qr->id}/active", ['is_active' => true])->assertStatus(401);
    }

    public function test_login_from_a_store_site_accepts_only_that_stores_owner(): void
    {
        Mail::fake();
        $a = $this->store('Basic', ['subdomain' => 'shopa']);
        $b = $this->store('Starter', ['subdomain' => 'shopb']);
        $site = $this->get('http://shopa.ambons.test/')->assertOk()->getContent();
        $this->assertStringContainsString('/s/shopa/admin', $site);   // the login link at the bottom
        $this->assertStringNotContainsString('store-owner-login', $this->get('http://' . $this->store('Gold', ['subdomain' => 'shopc'])->subdomain . '.ambons.test/')->getContent());   // Plan 2 has its own admin

        $this->get('http://ambons.test/login?store=shopa')->assertOk();   // full URL: the earlier tenant request left the app on the store host
        $this->postJson('http://ambons.test/login/code', ['identifier' => $b->email])->assertStatus(403);
        $this->postJson('http://ambons.test/login/code', ['identifier' => 'nobody@example.com'])->assertStatus(403);
        $this->postJson('http://ambons.test/login/code', ['identifier' => $a->email])->assertOk();

        // a code issued for the other store cannot open a session here either
        MarketingSetting::setVal('otp_test_code', '123456');
        $t = PartnerOtp::issue('login', $b->email, 'store:' . $b->id, '127.0.0.1', null, true);
        $this->postJson('http://ambons.test/login/verify', ['token' => $t['token'], 'code' => '123456'])->assertStatus(403);
        $this->assertNull(session('store_id'));
        DB::table('partner_otps')->delete();
        $t = PartnerOtp::issue('login', $a->email, 'store:' . $a->id, '127.0.0.1', null, true);
        $this->postJson('http://ambons.test/login/verify', ['token' => $t['token'], 'code' => '123456'])->assertOk();
        $this->assertSame($a->id, session('store_id'));

        $this->flushSession();
        $this->get('http://ambons.test/login')->assertOk();   // the normal login has no store limit
        $this->postJson('http://ambons.test/login/code', ['identifier' => $b->email])->assertOk();
    }

    public function test_grid_saves_one_feature_and_plan_form_keeps_the_others(): void
    {
        $admin = $this->withSession(['ambons_admin_logged_in' => true]);
        $plan = \App\Models\Plan::where('name', 'Basic')->firstOrFail();
        $f = \App\Models\Feature::where('type', 'limit')->firstOrFail();
        $admin->putJson("/api/admin/plans/{$plan->id}/features/{$f->id}", ['enabled' => true, 'limit' => 7])->assertOk();
        $this->assertSame(['enabled' => true, 'limit' => 7], $plan->featureMap()[$f->key]);
        $admin->putJson("/api/admin/plans/{$plan->id}", ['name' => 'Basic', 'product' => 'medical-store', 'price' => 10, 'billing' => 'monthly', 'notice_hours' => 24])->assertOk();
        $this->assertSame(7, $plan->featureMap()[$f->key]['limit']);   // the form no longer carries features, so none are wiped
        $admin->putJson("/api/admin/plans/{$plan->id}", ['name' => 'Basic', 'product' => 'medical-store', 'price' => 10, 'billing' => 'monthly', 'notice_hours' => 700])->assertJsonValidationErrors('notice_hours');
    }

    public function test_expiry_notice_shows_only_inside_the_plans_window(): void
    {
        $plan = \App\Models\Plan::where('name', 'Basic')->firstOrFail();
        $plan->update(['notice_hours' => 48]);
        $s = \App\Models\Store::create(['store_name' => 'N', 'owner_name' => 'O', 'mobile' => '9765400099', 'email' => 'n@example.com', 'city' => 'Lucknow', 'status' => 'approved', 'site_status' => 'live', 'plan_id' => $plan->id, 'plan_ends_at' => now()->addHours(50), 'setup_done_at' => now()]);
        $this->assertNull($s->expiryNotice());
        $s->update(['plan_ends_at' => now()->addHours(47)]);
        $this->assertNotNull($s->fresh()->expiryNotice());
        $this->withSession(['store_id' => $s->id])->get('/store/dashboard')->assertOk()->assertSee('id="expiryNotice"', false);
        $s->update(['plan_ends_at' => now()->subHour()]);
        $this->assertNull($s->fresh()->expiryNotice());
    }
}
