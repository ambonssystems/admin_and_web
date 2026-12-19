<?php

namespace Tests\Feature;

use App\Models\HelpRequest;
use App\Models\HelpSlot;
use App\Models\Store;
use App\Services\DemoStore;
use App\Services\PlanTestUsers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class StoreSetupHelpTest extends TestCase
{
    use RefreshDatabase;

    private function store(array $over = []): Store
    {
        return Store::create($over + ['store_name' => 'S', 'owner_name' => 'O', 'mobile' => '9899900011', 'email' => 's@example.com', 'city' => 'Pune', 'status' => 'approved']);
    }

    private function slot(string $time = '10:00', int $days = 3): HelpSlot
    {
        return HelpSlot::create(['slot_date' => now('Asia/Kolkata')->addDays($days)->toDateString(), 'slot_time' => $time]);
    }

    private function admin()
    {
        return $this->withSession(['ambons_admin_logged_in' => true]);
    }

    public function test_setup_and_help_need_a_store_session(): void
    {
        $this->get('/store/setup')->assertRedirect(route('partner.login'));
        $this->getJson('/store/help/slots')->assertForbidden();
        $this->postJson('/store/help', ['slot_id' => 1])->assertForbidden();
    }

    public function test_setup_page_renders_for_a_store(): void
    {
        $s = $this->store();
        $this->withSession(['store_id' => $s->id])->get('/store/setup')->assertOk()->assertSee('Request visit')->assertSee('Store photo');
    }

    public function test_setup_validates_and_saves_with_photos(): void
    {
        $s = $this->store();
        $data = ['store_name' => 'Care Pharmacy', 'drug_licence_no' => 'KA/BLR/12345', 'licence_holder' => 'A Kumar', 'licence_address' => 'MG Road', 'licence_valid_upto' => now()->addYear()->format('d/m/Y'),
            'store_address' => 'MG Road, Pune', 'pincode' => '411001', 'pharmacist_name' => 'R Sharma', 'pharmacist_reg_no' => 'PH123'];
        $this->withSession(['store_id' => $s->id])->postJson('/store/setup', $data)->assertStatus(422)->assertJsonValidationErrors(['pharmacist_photo', 'logo']);
        $r = $this->withSession(['store_id' => $s->id])->postJson('/store/setup', $data + [
            'pharmacist_photo' => UploadedFile::fake()->image('p.jpg'), 'logo' => UploadedFile::fake()->image('l.png'), 'store_photo' => UploadedFile::fake()->image('s.jpg', 800, 600)]);
        $r->assertOk()->assertJsonPath('redirect', route('store.dashboard'));
        $s->refresh();
        $this->assertNotNull($s->setup_done_at);
        $this->assertStringStartsWith('/uploads/stores/' . $s->id . '/storefront-', $s->store_photo);
        @unlink(public_path($s->store_photo)); @unlink(public_path($s->logo)); @unlink(public_path($s->pharmacist_photo));
    }

    public function test_setup_rejects_non_images(): void
    {
        $s = $this->store();
        $this->withSession(['store_id' => $s->id])->postJson('/store/setup', ['store_photo' => UploadedFile::fake()->create('x.php', 10, 'text/x-php')])->assertStatus(422)->assertJsonValidationErrors('store_photo');
    }

    public function test_booking_a_slot_once(): void
    {
        $s = $this->store(); $other = $this->store(['mobile' => '9899900012', 'email' => 't@example.com']);
        $slot = $this->slot();
        $this->withSession(['store_id' => $s->id])->getJson('/store/help/slots')->assertOk()->assertJsonPath('days.0.slots.0.id', $slot->id);
        $this->withSession(['store_id' => $s->id])->postJson('/store/help', ['slot_id' => $slot->id])->assertOk();
        $this->withSession(['store_id' => $s->id])->postJson('/store/help', ['slot_id' => $this->slot('11:00')->id])->assertStatus(422);   // one open request per store
        $this->withSession(['store_id' => $other->id])->postJson('/store/help', ['slot_id' => $slot->id])->assertStatus(422);              // slot already taken
        $this->assertSame(1, HelpRequest::count());
    }

    public function test_past_slots_are_not_offered_or_bookable(): void
    {
        $s = $this->store();
        $past = HelpSlot::create(['slot_date' => now('Asia/Kolkata')->subDay()->toDateString(), 'slot_time' => '10:00']);
        $this->withSession(['store_id' => $s->id])->getJson('/store/help/slots')->assertOk()->assertJsonPath('days', []);
        $this->withSession(['store_id' => $s->id])->postJson('/store/help', ['slot_id' => $past->id])->assertStatus(422);
    }

    public function test_admin_help_endpoints_need_admin_and_manage_slots_and_requests(): void
    {
        $this->getJson('/api/admin/help')->assertUnauthorized();
        $this->postJson('/api/admin/help/slots', [])->assertUnauthorized();

        $date = now('Asia/Kolkata')->addDays(2)->format('d/m/Y');
        $this->admin()->postJson('/api/admin/help/slots', ['date' => $date, 'times' => '10:00, 14:30'])->assertOk()->assertJsonCount(2, 'slots');
        $this->admin()->postJson('/api/admin/help/slots', ['date' => $date, 'times' => '25:00'])->assertStatus(422);
        $s = $this->store();
        $slot = HelpSlot::first();
        $this->withSession(['store_id' => $s->id])->postJson('/store/help', ['slot_id' => $slot->id])->assertOk();
        $req = HelpRequest::first();
        $this->admin()->deleteJson('/api/admin/help/slots/' . $slot->id)->assertStatus(422);   // booked
        $this->admin()->putJson('/api/admin/help/requests/' . $req->id, ['status' => 'scheduled', 'assigned_to' => 'Ravi', 'note' => 'Bring laptop'])->assertOk()->assertJsonPath('requests.0.status', 'scheduled');
        $this->admin()->deleteJson('/api/admin/help/requests/' . $req->id)->assertOk();
        $this->admin()->deleteJson('/api/admin/help/slots/' . $slot->id)->assertOk();
    }

    public function test_one_test_user_per_plan_with_its_own_login_and_only_its_plan_features(): void
    {
        $plans = \App\Models\Plan::orderBy('id')->get();
        PlanTestUsers::sync();
        $users = \App\Models\TestUser::whereNotNull('plan_id')->get();
        $this->assertCount($plans->count(), $users);
        $this->assertSame($users->count(), $users->pluck('email')->unique()->count());
        $this->assertSame($users->count(), $users->pluck('mobile')->unique()->count());

        $starter = \App\Models\Plan::where('name', 'Starter')->first();
        $pro = \App\Models\Plan::where('name', 'Pro')->first();
        $tuStarter = $users->firstWhere('plan_id', $starter->id);
        $r = $this->withSession(['test_user_id' => $tuStarter->id])->get('/store/dashboard')->assertOk()->assertSee('Starter');
        $r->assertSee('WhatsApp button')->assertDontSee('Custom domain')->assertDontSee('Hindi language');
        $this->withSession(['test_user_id' => $users->firstWhere('plan_id', $pro->id)->id])->get('/store/dashboard')->assertOk()->assertSee('Custom domain')->assertSee('Hindi language');

        $order = PlanTestUsers::ordered()->whereNotNull('plan_id')->pluck('plan_name')->values()->all();
        $this->assertSame(['Free trial – 3 weeks', 'Starter', 'Pro'], $order);
    }

    public function test_demo_store_sits_on_the_top_plan_and_is_hidden(): void
    {
        $s = DemoStore::sync();
        $this->assertSame('Pro', $s->plan->name);
        $this->assertSame('ambonsmedical', $s->subdomain);
        foreach (\App\Models\Feature::all() as $f) $this->assertTrue($s->can($f->key), $f->key);
        $this->admin()->getJson('/api/admin/plans')->assertOk()->assertJsonCount(0, 'stores');
        $this->postJson('/login/code', ['identifier' => 'demo@ambons.invalid'])->assertStatus(404);
    }

    public function test_robots_llms_and_sitemap_never_list_private_paths(): void
    {
        \App\Models\MarketingSetting::setVal('robots_txt', "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /api/\nDisallow: /login\nSitemap: https://x.test/sitemap.xml\n", true, 'seo');
        $robots = $this->get('/robots.txt')->assertOk()->getContent();
        foreach (['admin', 'api', 'login'] as $w) $this->assertStringNotContainsString($w, strtolower($robots));
        $this->assertStringContainsString('Sitemap:', $robots);
        foreach (['/admin', '/login', '/api/', '/store/', '/partner'] as $w) {
            $this->assertStringNotContainsString($w, $this->get('/llms.txt')->getContent());
            $this->assertStringNotContainsString($w, $this->get('/sitemap.xml')->getContent());
        }
        $this->get('/login')->assertHeader('X-Robots-Tag');
    }
}
