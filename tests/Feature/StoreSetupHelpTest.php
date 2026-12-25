<?php

namespace Tests\Feature;

use App\Models\HelpTicket;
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

    private function admin()
    {
        return $this->withSession(['ambons_admin_logged_in' => true]);
    }

    public function test_setup_and_help_need_a_store_session(): void
    {
        $this->get('/store/setup')->assertRedirect(route('partner.login'));
        $this->getJson('/store/help')->assertForbidden();
        $this->postJson('/store/help', ['message' => 'Hi'])->assertForbidden();
    }

    public function test_setup_page_renders_for_a_store(): void
    {
        $s = $this->store();
        $this->withSession(['store_id' => $s->id])->get('/store/setup')->assertOk()->assertSee('Ask for help')->assertDontSee('Request visit')->assertSee('Store photo');
    }

    public function test_setup_validates_and_saves_with_photos(): void
    {
        $s = $this->store();
        $data = ['store_type' => 'retail', 'state' => 'Maharashtra', 'city' => 'Pune', 'store_name' => 'Care Pharmacy', 'drug_licence_no' => 'KA/BLR/12345', 'licence_holder' => 'A Kumar', 'licence_address' => 'MG Road', 'licence_valid_upto' => now()->addYear()->format('d/m/Y'),
            'store_address' => 'Shop 4, MG Road, Camp, Pune', 'pincode' => '411001', 'pharmacist_name' => 'R Sharma', 'pharmacist_reg_no' => 'PH123'];
        $this->withSession(['store_id' => $s->id])->postJson('/store/setup', $data)->assertStatus(422)->assertJsonValidationErrors('pharmacist_photo')->assertJsonMissingValidationErrors(['logo', 'favicon']);
        $r = $this->withSession(['store_id' => $s->id])->postJson('/store/setup', $data + [
            'pharmacist_photo' => UploadedFile::fake()->image('p.jpg'), 'logo' => UploadedFile::fake()->image('l.png', 600, 200), 'store_photo' => UploadedFile::fake()->image('s.jpg', 800, 600)]);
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

    public function test_setup_rejects_bad_formats_and_big_files(): void
    {
        $s = $this->store();
        $bad = fn (array $d) => $this->withSession(['store_id' => $s->id])->postJson('/store/setup', $d)->assertStatus(422)->assertJsonValidationErrors(array_keys($d));
        $bad(['drug_licence_no' => 'ABCDEF', 'pharmacist_reg_no' => '12', 'pincode' => '999999', 'store_address' => 'MG Road', 'licence_valid_upto' => '31/02/2030']);
        $bad(['drug_licence_no' => 'UP--1234', 'pincode' => '290001', 'licence_valid_upto' => '01/01/2020', 'logo' => UploadedFile::fake()->image('l.png', 600, 200)->size(2049)]);
        $this->withSession(['store_id' => $s->id])->postJson('/store/setup', ['drug_licence_no' => 'up 3220b/001234', 'pharmacist_reg_no' => 'Reg/2456/1234', 'pincode' => '226001'])
            ->assertJsonMissingValidationErrors(['drug_licence_no', 'pharmacist_reg_no', 'pincode']);
    }

    public function test_sign_up_opens_the_store_form(): void
    {
        $this->get('/signup')->assertRedirect('/signup/store');
    }

    public function test_help_chat_gives_a_token_queues_and_shows_the_reply(): void
    {
        $s = $this->store(); $other = $this->store(['mobile' => '9899900012', 'email' => 't@example.com']);
        $as = fn (Store $x) => $this->withSession(['store_id' => $x->id]);
        $as($s)->getJson('/store/help')->assertOk()->assertJsonPath('ticket', null);
        $as($s)->postJson('/store/help', ['message' => '<script>alert(1)</script>'])->assertStatus(422);
        $as($s)->postJson('/store/help', ['message' => ''])->assertStatus(422);
        $as($s)->postJson('/store/help', ['message' => 'My photo will not upload'])->assertOk()->assertJsonPath('ticket.position', 1)->assertJsonPath('ticket.token', 'HT-' . (1000 + HelpTicket::first()->id));
        $as($s)->postJson('/store/help', ['message' => 'It is a big file'])->assertOk()->assertJsonCount(2, 'ticket.messages');
        $as($other)->postJson('/store/help', ['message' => 'Hello'])->assertOk()->assertJsonPath('ticket.position', 2)->assertJsonCount(1, 'ticket.messages');   // only its own chat
        $this->assertSame(2, HelpTicket::count());

        $t = HelpTicket::where('store_id', $s->id)->first();
        $this->flushSession();
        $this->getJson('/api/admin/help')->assertUnauthorized();
        $this->postJson("/api/admin/help/tickets/{$t->id}/reply", ['message' => 'x'])->assertUnauthorized();
        $this->admin()->getJson('/api/admin/help')->assertOk()->assertJsonPath('tickets.0.id', $t->id)->assertJsonPath('tickets.0.needs_reply', true);
        $this->admin()->postJson("/api/admin/help/tickets/{$t->id}/reply", ['message' => 'Try a smaller photo'])->assertOk();
        $as($s)->getJson('/store/help')->assertJsonPath('ticket.position', null)->assertJsonPath('ticket.messages.2.from', 'admin');
        $this->admin()->postJson("/api/admin/help/tickets/{$t->id}/close")->assertOk();
        $this->admin()->postJson("/api/admin/help/tickets/{$t->id}/reply", ['message' => 'late'])->assertStatus(422);
        $as($s)->postJson('/store/help', ['message' => 'New problem'])->assertOk()->assertJsonCount(1, 'ticket.messages');
    }

    public function test_help_chat_files_are_checked_private_and_only_for_their_owner(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $s = $this->store(); $other = $this->store(['mobile' => '9899900012', 'email' => 't@example.com']);
        $send = fn (UploadedFile $f) => $this->withSession(['store_id' => $s->id])->post('/store/help', ['file' => $f], ['Accept' => 'application/json']);

        $send(UploadedFile::fake()->createWithContent('x.php', '<?php echo 1;'))->assertStatus(422);
        $send(UploadedFile::fake()->createWithContent('x.svg', '<svg><script>alert(1)</script></svg>'))->assertStatus(422);
        $send(UploadedFile::fake()->createWithContent('a.png', '<script>alert(1)</script>'))->assertStatus(422);
        $send(UploadedFile::fake()->createWithContent('a.pdf', "%PDF-1.4\n<< /S /J#61vaScript /JS (app.alert(1)) >>"))->assertStatus(422);
        $send(UploadedFile::fake()->image('big.jpg')->size(2049))->assertStatus(422);
        $this->assertSame(0, HelpTicket::count());

        $png = UploadedFile::fake()->image('shot<b>.png', 20, 20);
        $hidden = UploadedFile::fake()->createWithContent('shot<b>.png', file_get_contents($png->getRealPath()) . '<script>alert(1)</script>');
        $id = $send($hidden)->assertOk()->assertJsonPath('ticket.messages.0.file', 'shotb.webp')->json('ticket.messages.0.id');
        $send(UploadedFile::fake()->createWithContent('bill.pdf', "%PDF-1.4\n<< /Type /Catalog >>"))->assertOk();
        $path = \App\Models\HelpMessage::find($id)->file_path;
        $this->assertStringNotContainsString('<script', \Illuminate\Support\Facades\Storage::disk('local')->get($path));   // redrawn from pixels

        $this->withSession(['store_id' => $s->id])->get("/store/help/file/$id")->assertOk()->assertDownload('shotb.webp')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->withSession(['store_id' => $other->id])->get("/store/help/file/$id")->assertNotFound();
        $this->flushSession();
        $this->get("/store/help/file/$id")->assertForbidden();
        $this->getJson("/api/admin/help/file/$id")->assertUnauthorized();
        $this->admin()->get("/api/admin/help/file/$id")->assertOk();
    }

    public function test_sample_banner_shows_on_the_demo_only(): void
    {
        config(['app.base_domain' => 'ambons.test']);
        DemoStore::sync();
        PlanTestUsers::sync();
        foreach (['basic', 'starter', 'gold', 'platinum'] as $sub) {
            $this->get("http://$sub.ambons.test/")->assertOk()->assertDontSee('Sample website made by')->assertSee('<div id="notice" hidden></div>', false);
        }
        $this->get('http://medicalstore.ambons.test/')->assertOk()->assertSee('Sample website made by');
        $this->get('http://ambons.test/store-demo/demo-store/')->assertOk()->assertSee('Sample website made by');
    }

    public function test_one_test_user_per_active_plan_with_its_own_website_and_only_its_plan_features(): void
    {
        config(['app.base_domain' => 'ambons.test']);
        PlanTestUsers::sync();
        PlanTestUsers::sync();   // running again adds nothing
        $users = \App\Models\TestUser::whereNotNull('plan_id')->where('is_enabled', true)->get();
        $this->assertCount(\App\Models\Plan::where('is_active', true)->where('product', 'medical-store')->count(), $users);
        $this->assertSame(['basic', 'enterprise', 'gold', 'platinum', 'starter', 'trial'], Store::where('is_demo', true)->where('subdomain', '!=', 'medicalstore')->orderBy('subdomain')->pluck('subdomain')->all());
        \App\Models\MarketingSetting::setVal('otp_test_code', '123456');
        \App\Models\MarketingSetting::setVal('otp_test_enabled', '1');

        foreach (['basic' => 'Basic', 'starter' => 'Starter', 'gold' => 'Gold', 'platinum' => 'Platinum'] as $sub => $name) {
            $this->get("http://$sub.ambons.test/")->assertOk();
            $u = $users->firstWhere('name', "Test · $name");
            $this->flushSession();
            $token = $this->postJson('http://ambons.test/login/code', ['identifier' => $u->email])->assertOk()->json('token');
            $this->postJson('http://ambons.test/login/verify', ['token' => $token, 'code' => '123456'])->assertOk();
            $this->assertSame($sub, Store::find(session('store_id'))->subdomain);
        }
        $this->withSession(['store_id' => Store::where('subdomain', 'basic')->value('id')])->get('http://ambons.test/store/dashboard')->assertOk()->assertSee('Basic')->assertDontSee('Own admin panel');
        $this->withSession(['store_id' => Store::where('subdomain', 'gold')->value('id')])->get('http://ambons.test/store/dashboard')->assertOk()->assertSee('Own admin panel');
    }

    public function test_trial_or_plan_end_closes_only_the_public_site_and_keeps_the_data(): void
    {
        config(['app.base_domain' => 'ambons.test']);
        $trial = \App\Models\Plan::where('is_trial', true)->first();
        $this->assertSame('1 week', $trial->trialLabel());
        $s = $this->store(['subdomain' => 'endshop', 'setup_done_at' => now()]);
        $this->assertNull(\App\Services\StoreLifecycle::startTrial($s, 'UP3220B/001234', 'endshop'));
        $this->get('http://endshop.ambons.test/')->assertOk();

        $this->travel(8)->days();
        $this->get('http://endshop.ambons.test/')->assertNotFound();   // closed at once, before the nightly job
        $this->withSession(['store_id' => $s->id])->get('http://ambons.test/store/dashboard')->assertOk()->assertSee('closed to the public');
        $this->travel(2)->years();
        \App\Services\StoreLifecycle::maintenance();
        $s->refresh();
        $this->assertSame('paused', $s->site_status);
        $this->assertNull($s->data_deleted_at);
        $this->assertNull($s->data_delete_at);
        $this->assertSame('UP3220B/001234', $s->drug_licence_no);

        // picks a plan later: the same data comes back, and that plan ends a year on
        $basic = \App\Models\Plan::where('name', 'Basic')->first();
        $basic->update(['price' => 999]);
        $this->assertNull(\App\Services\StoreLifecycle::choosePlan($s, $basic->fresh()));
        $this->get('http://endshop.ambons.test/')->assertNotFound();   // not open until paid and approved
        \App\Services\StoreLifecycle::markPaid($s->fresh(), 'cash');
        $this->assertNull(\App\Services\StoreLifecycle::approve($s->fresh()));
        $this->get('http://endshop.ambons.test/')->assertOk();
        $this->travel(366)->days();
        $this->get('http://endshop.ambons.test/')->assertNotFound();
    }

    public function test_demo_store_sits_on_the_top_plan_and_is_hidden(): void
    {
        $s = DemoStore::sync();
        $this->assertSame('Enterprise', $s->plan->name);
        $this->assertSame('medicalstore', $s->subdomain);
        $this->assertGreaterThan(0, \App\Models\StoreProduct::where('store_id', $s->id)->count());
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

    public function test_pharmacist_number_is_required_only_for_retail_and_state_city_must_match(): void
    {
        $s = $this->store();
        $post = fn (array $d) => $this->withSession(['store_id' => $s->id])->postJson('/store/setup', $d);
        $post(['store_type' => 'retail', 'state' => 'Uttar Pradesh'])->assertJsonValidationErrors('pharmacist_reg_no');
        $post(['store_type' => 'wholesale', 'state' => 'Uttar Pradesh'])->assertJsonMissingValidationErrors(['pharmacist_reg_no', 'state', 'store_type']);
        foreach (['RLF20UP2025000000', 'WLF20B2025UP000000', 'UP8020000000', '20B-MH-MZ2-300000', '21B-400000'] as $dl) {
            $post(['drug_licence_no' => $dl])->assertJsonMissingValidationErrors('drug_licence_no');
        }
        foreach (['REG/010125/0100000', 'R/000000', '123456'] as $reg) $post(['pharmacist_reg_no' => $reg])->assertJsonMissingValidationErrors('pharmacist_reg_no');
        $this->postJson('/signup/store/code', ['state' => 'Maharashtra', 'city' => 'Lucknow'])->assertJsonValidationErrors('city');
        $this->postJson('/signup/store/code', ['state' => 'Maharashtra', 'city' => 'Pune'])->assertJsonMissingValidationErrors(['city', 'state']);
    }

    public function test_the_logo_must_be_horizontal(): void
    {
        $s = $this->store();
        $this->withSession(['store_id' => $s->id])->postJson('/store/setup', ['logo' => UploadedFile::fake()->image('l.png', 300, 300)])->assertJsonValidationErrors('logo');
        $this->withSession(['store_id' => $s->id])->postJson('/store/setup', ['logo' => UploadedFile::fake()->image('l.png', 600, 200)])->assertJsonMissingValidationErrors('logo');
    }
}
