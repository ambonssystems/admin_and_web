<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\MarketingSetting;
use App\Services\PartnerOtp;
use Database\Seeders\AmbonsCmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private const PASS = 'Pw-hardening-123';

    private function admin(): AdminUser
    {
        return AdminUser::factory()->create(['password' => Hash::make(self::PASS)]);
    }

    private function login(AdminUser $a): void
    {
        $this->postJson('/api/admin/login', ['email' => $a->email, 'password' => self::PASS])->assertOk();
    }

    // ---- 1. the admin screen exists only for a signed-in admin ----

    public function test_visitor_gets_login_only_and_no_cms_payload_but_admin_gets_the_shell(): void
    {
        AmbonsCmsSeeder::resetDefaults();
        $this->get('/admin')->assertOk()->assertSee('admLoginForm', false)->assertDontSee('id="admShell"', false)->assertDontSee('Mobile admin navigation', false)->assertSee('site: null', false)->assertDontSee('hero', false);

        $this->login($this->admin());
        $this->get('/admin')->assertOk()->assertSee('id="admShell"', false)->assertDontSee('admLoginForm', false);
    }

    // ---- 3. WhatsApp webhook ----

    public function test_whatsapp_webhook_needs_env_verify_token_and_a_valid_signature(): void
    {
        $body = json_encode(['entry' => []]);
        $post = fn (?string $sig) => $this->call('POST', '/api/webhook/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json'] + ($sig ? ['HTTP_X_HUB_SIGNATURE_256' => $sig] : []), $body);

        config(['services.whatsapp.verify_token' => '', 'services.whatsapp.app_secret' => '']);
        $this->get('/api/webhook/whatsapp?hub.mode=subscribe&hub.verify_token=&hub.challenge=X')->assertForbidden();   // not configured: closed
        $this->get('/api/webhook/whatsapp?hub.mode=subscribe&hub.verify_token=ambons_wa_247_verify&hub.challenge=X')->assertForbidden();   // old default token is dead
        $post('sha256=' . hash_hmac('sha256', $body, ''))->assertForbidden();

        config(['services.whatsapp.verify_token' => 'tok-1', 'services.whatsapp.app_secret' => 'sec-1']);
        $this->get('/api/webhook/whatsapp?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=X')->assertForbidden();
        $this->get('/api/webhook/whatsapp?hub.mode=subscribe&hub.verify_token=tok-1&hub.challenge=OK')->assertOk()->assertSee('OK');
        $post(null)->assertForbidden();
        $post('sha256=' . hash_hmac('sha256', $body, 'other'))->assertForbidden();
        $post('sha256=' . hash_hmac('sha256', $body, 'sec-1'))->assertOk();
    }

    // ---- 4. XSS ----

    public function test_blog_body_is_allow_list_sanitized_on_save_and_on_output(): void
    {
        $this->login($this->admin());
        $evil = '<h2>Hi</h2><div class="cmd-block"><div class="cmd-head"><span>bash</span><button type="button" class="cmd-copy-btn" onclick="x()"><span>Copy</span></button></div><pre>php artisan</pre></div>'
            . '<script>alert(1)</script><img src=x onerror=alert(3)><a href="javascript:alert(4)">x</a><p onclick="a()">ok</p><svg/onload=alert(2)>';
        $r = $this->postJson('/api/admin/marketing/blogs', ['title' => 'Safe post', 'status' => 'published', 'content' => $evil])->assertSuccessful();
        $saved = $r->json('data.content');
        foreach (['<script', 'onerror', 'onload', 'onclick', 'javascript:', '<svg'] as $bad) $this->assertStringNotContainsString($bad, $saved);
        $this->assertStringContainsString('<h2>Hi</h2>', $saved);
        $this->assertStringContainsString('class="cmd-block"', $saved);   // the editor's command block survives
        $this->assertStringContainsString('class="cmd-copy-btn"', $saved);

        // a row saved before this fix is cleaned again when shown
        $slug = $r->json('data.slug');
        DB::table('blogs')->where('slug', $slug)->update(['content' => '<p>hello</p><img src=x onerror=alert(9)><script>alert(8)</script>']);
        $this->get('/blog/' . $slug)->assertOk()->assertSee('hello')->assertDontSee('onerror', false)->assertDontSee('alert(8)', false);
    }

    public function test_custom_page_content_is_stored_as_plain_text(): void
    {
        $this->login($this->admin());
        $r = $this->postJson('/api/admin/pages', ['title' => 'Refunds', 'content' => "Para one<script>alert(1)</script>\n\nPara <b>two</b>"])->assertOk();
        $this->assertStringNotContainsString('<', $r->json('data.content'));
        $this->postJson('/api/admin/pages', ['title' => '<img src=x onerror=1>', 'content' => 'x'])->assertStatus(422);
    }

    public function test_every_response_carries_a_csp_and_svg_uploads_are_refused(): void
    {
        $csp = $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);

        $this->login($this->admin());
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>');
        $this->post('/api/admin/marketing/blogs/upload-image', ['image' => $svg], ['Accept' => 'application/json'])->assertStatus(422);
        $this->post('/api/admin/media', ['file' => $svg, 'type' => 'logo'], ['Accept' => 'application/json'])->assertStatus(422);
    }

    // ---- 5. field validation ----

    public function test_public_forms_reject_markup_and_scripts(): void
    {
        $this->postJson('/api/chat', ['message' => '<script>alert(1)</script>'])->assertStatus(422);
        $this->postJson('/api/chat', ['message' => 'Need a pharmacy website, price?'])->assertStatus(201);

        $ok = ['name' => 'Ravi Kumar', 'mobile' => '9876543210', 'email' => 'ravi@example.com', 'state' => 'Karnataka', 'district' => 'Bengaluru Urban', 'km_range' => 10];
        foreach (['name' => '<script>x</script>', 'state' => 'KA"><img src=x>', 'district' => 'a{b}'] as $field => $bad) {
            $this->postJson('/become-a-partner/code', [$field => $bad] + $ok)->assertStatus(422)->assertJsonValidationErrors($field);
        }
        $store = ['store_name' => 'Gupta Medicals & Co.', 'owner_name' => "D'Souza", 'mobile' => '9876543211', 'email' => 'g@example.com', 'city' => 'Pune', 'product' => 'x'];
        foreach (['store_name' => '<b>x</b>', 'owner_name' => 'Ravi123', 'city' => '<svg onload=1>'] as $field => $bad) {
            $this->postJson('/signup/store/code', [$field => $bad] + $store)->assertStatus(422)->assertJsonValidationErrors($field);
        }
    }

    public function test_cms_sections_only_accept_plain_text_links_and_colours(): void
    {
        $this->login($this->admin());
        $hero = AmbonsCmsSeeder::defaults()['hero'];
        $this->putJson('/api/admin/content/hero', ['data' => $hero])->assertOk();   // the shipped defaults are valid

        $bad = $hero; $bad['headline'] = '<script>alert(1)</script>';
        $this->putJson('/api/admin/content/hero', ['data' => $bad])->assertStatus(422);
        $bad = $hero; $bad['primary_cta_url'] = 'javascript:alert(1)';
        $this->putJson('/api/admin/content/hero', ['data' => $bad])->assertStatus(422);
        $bad = $hero; $bad['evil key!'] = 'x';
        $this->putJson('/api/admin/content/hero', ['data' => $bad])->assertStatus(422);

        $theme = AmbonsCmsSeeder::defaults()['theme']; $theme['blue'] = 'red;}body{display:none';
        $this->putJson('/api/admin/content/theme', ['data' => $theme])->assertStatus(422);
        foreach (['services_section', 'how_section', 'contact_section', 'footer_section', 'chat_section', 'brand', 'seo', 'marquee_fields'] as $k) {
            $this->putJson("/api/admin/content/$k", ['data' => AmbonsCmsSeeder::defaults()[$k]])->assertOk();
        }
    }

    // ---- 6. lockout and OTP ----

    public function test_admin_account_locks_after_five_wrong_passwords_even_from_other_ips(): void
    {
        $a = $this->admin();
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.$i"])->postJson('/api/admin/login', ['email' => $a->email, 'password' => 'wrong-pass-' . $i])->assertStatus(401);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])->postJson('/api/admin/login', ['email' => $a->email, 'password' => self::PASS])->assertStatus(429);
    }

    public function test_otp_is_always_six_digits_and_a_verified_token_does_not_accept_any_code(): void
    {
        MarketingSetting::setVal('otp_length', '4', true, 'otp');
        $this->assertSame(6, PartnerOtp::settings()['length']);

        DB::table('partner_otps')->insert(['token' => 'tok', 'purpose' => 'login', 'email' => 'a@b.in', 'mobile' => '9876543210', 'code_hash' => hash_hmac('sha256', 'tok|123456', (string) config('app.key')),
            'expires_at' => now()->addMinutes(5), 'sent_at' => now(), 'created_at' => now()]);
        $this->assertTrue(PartnerOtp::verify('tok', 'login', '123456')['ok']);
        $this->assertFalse(PartnerOtp::verify('tok', 'login', '000000')['ok']);   // used to return ok for any code
        $this->assertTrue(PartnerOtp::verify('tok', 'login', '123456')['ok']);
    }

    // ---- 7. masked email ----

    public function test_masked_email_shows_the_edges_and_six_to_eight_stars(): void
    {
        $this->assertSame('ra******89@gmail.com', PartnerOtp::mask('rahul1989@gmail.com'));
        $this->assertSame('a******@x.in', PartnerOtp::mask('ab@x.in'));
        $this->assertSame('av********me@x.in', PartnerOtp::mask('averyveryverylongname@x.in'));
        foreach (['ab', 'abcd', 'abcdef', 'abcdefghijklmnopqrstuv'] as $u) {
            $this->assertMatchesRegularExpression('/\*{6,8}/', PartnerOtp::mask("$u@x.in"));
            $this->assertDoesNotMatchRegularExpression('/\*{9}/', PartnerOtp::mask("$u@x.in"));
        }
    }
}
