<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\ChatLead;
use Database\Seeders\AmbonsCmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AmbonsCmsTest extends TestCase
{
    use RefreshDatabase;

    private string $adminEmail;
    private string $adminPass;

    protected function setUp(): void
    {
        parent::setUp();
        AmbonsCmsSeeder::resetDefaults();
        $this->adminPass = 'Pw-' . Str::random(20);   // a fresh admin per test; nothing creates one by itself
        $this->adminEmail = AdminUser::factory()->create(['password' => Hash::make($this->adminPass)])->email;
    }

    public function test_ambons_homepage_renders_exact_cms_content_and_saves_chat_leads(): void
    {
        $res = $this->get('/');
        $res->assertOk();
        $res->assertSee(AmbonsCmsSeeder::defaults()['hero']['headline']);
        $res->assertSee('What we build');
        $res->assertSee('How a project goes');
        $res->assertSee('Tell us what your business needs.');
        $res->assertSee('info@ambons.com');
        $res->assertSee('+91 88845 60800');

        // Visitor submits chat message via AJAX
        $chat = $this->postJson('/api/chat', ['message' => 'Need an e-commerce platform']);
        $chat->assertStatus(201)->assertJsonStructure(['id', 'reply']);
        $this->assertDatabaseHas('chat_leads', ['message' => 'Need an e-commerce platform', 'status' => 'new']);
    }

    public function test_admin_panel_ajax_updates_reflect_immediately_on_frontend(): void
    {
        $admin = $this->get('/admin');
        $admin->assertOk();
        $admin->assertSee('/fonts/hgi.css', false);
        // Visitors get the login form only: no admin screen in the page, no CMS payload
        $admin->assertSee('admLoginForm', false);
        $admin->assertDontSee('id="admShell"', false);
        $admin->assertDontSee('fixed bottom-0 inset-x-0 z-50 md:hidden', false);
        $admin->assertSee('site: null', false);

        // Unauthenticated API blocked
        $this->getJson('/api/admin/content')->assertStatus(401);

        // AJAX Login
        $this->postJson('/api/admin/login', [
            'email' => $this->adminEmail,
            'password' => $this->adminPass,
        ])->assertOk()->assertJsonPath('authenticated', true);

        // Fetch CMS content + leads
        $this->getJson('/api/admin/content')
            ->assertOk()
            ->assertJsonStructure(['site', 'leads', 'new_leads_count']);

        // Update Hero section via AJAX
        $hero = AmbonsCmsSeeder::defaults()['hero'];
        $hero['headline'] = 'Digital products, built by Ambons.';
        $this->putJson('/api/admin/content/hero', ['data' => $hero])
            ->assertOk()
            ->assertJsonPath('site.hero.headline', 'Digital products, built by Ambons.');

        // Confirm live frontend now displays the updated headline from DB
        $this->get('/')->assertOk()->assertSee('Digital products, built by Ambons.');

        // Manage chat lead via AJAX
        $lead = ChatLead::create(['message' => 'Test lead', 'status' => 'new']);
        $this->patchJson("/api/admin/leads/{$lead->id}", ['status' => 'read'])
            ->assertOk()
            ->assertJsonPath('lead.status', 'read');
        $this->deleteJson("/api/admin/leads/{$lead->id}")->assertOk();
        $this->assertNull(ChatLead::find($lead->id));

        // Update UI & Font Colors via AJAX and verify live injection
        $theme = AmbonsCmsSeeder::defaults()['theme'];
        $theme['blue'] = '#0f766e';
        $theme['ink'] = '#111827';
        $this->putJson('/api/admin/content/theme', ['data' => $theme])->assertOk();
        $this->get('/')->assertOk()->assertSee('--blue:#0f766e;', false)->assertSee('--ink:light-dark(#111827,', false);
    }

    public function test_marketing_module_all_seven_subtabs_and_public_routes(): void
    {
        // Public sendBeacon tracker endpoint (no CSRF required)
        $this->postJson('/api/track', [
            'session_id' => 'sess_test_1',
            'event_type' => 'click',
            'element_name' => 'whatsapp_btn',
            'page_url' => '/',
            'utm_source' => 'meta',
        ])->assertStatus(201)->assertJsonPath('ok', true);

        // Public SEO / GEO / Blog / Legal endpoints (no /admin in sitemap!)
        $this->get('/robots.txt')->assertOk()->assertDontSee('/admin', false)->assertDontSee('/api/', false);   // robots.txt must not list private paths
        $this->get('/llms.txt')->assertOk()->assertSee('Ambons Systems', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('<urlset', false)->assertSee('/store-demo/demo-store', false)->assertDontSee('/admin', false);
        $this->get('/blog')->assertOk()->assertSee('Guides', false);
        $this->get('/play-privacy')->assertOk()->assertSee('Google Play App Privacy Policy');
        $this->get('/privacy-policy')->assertOk()->assertSee('Privacy Policy');
        $this->get('/terms')->assertOk()->assertSee('Terms of Service');
        $this->get('/refund-policy')->assertOk()->assertSee('Refund');

        // Authenticate Admin
        $this->postJson('/api/admin/login', ['email' => $this->adminEmail, 'password' => $this->adminPass])->assertOk();

        // 1. Live Analytics
        $this->getJson('/api/admin/marketing/analytics')->assertOk()->assertJsonStructure(['kpis', 'sources', 'events']);

        // 2 & 3 & 4. Settings, SEO/GEO, Search Console, Ads & Pixels, Sitemap
        $this->getJson('/api/admin/marketing/settings')->assertOk()->assertJsonStructure(['settings', 'seo_pages', 'pseo_pages']);
        $this->putJson('/api/admin/marketing/settings', [
            'settings' => [
                'ga4_id' => ['value' => 'G-TEST1234', 'is_active' => true, 'group' => 'ads'],
                'google_verification_tag' => ['value' => 'gsc-verify-token', 'is_active' => true, 'group' => 'webmaster'],
            ],
        ])->assertOk();
        $this->get('/')->assertOk()->assertSee('G-TEST1234', false)->assertSee('gsc-verify-token', false);
        $this->postJson('/api/admin/marketing/sitemap/generate')->assertOk()->assertJsonStructure(['url', 'urls_count']);

        // pSEO page creation
        $this->postJson('/api/admin/marketing/pseo-pages', [
            'city' => 'Kanpur',
            'industry' => 'Medical Store Website',
            'headline' => 'Medical Store Website in Kanpur',
        ])->assertOk();
        $this->get('/medical-store-website-kanpur')->assertOk()->assertSee('Kanpur', false);

        // 5. Blogs CRUD
        $blog = $this->postJson('/api/admin/marketing/blogs', [
            'title' => 'Test SEO Guide',
            'content' => 'Full engineering guide content.',
            'status' => 'published',
        ])->assertOk();
        $this->get('/blog/test-seo-guide')->assertOk()->assertSee('Test SEO Guide', false);
        $this->deleteJson('/api/admin/marketing/blogs/' . $blog->json('data.id'))->assertOk();

        // 6. WhatsApp Marketing
        $this->getJson('/api/admin/marketing/whatsapp')->assertOk()->assertJsonStructure(['templates', 'leads']);
        $wt = $this->postJson('/api/admin/marketing/whatsapp/templates', ['name' => 'Demo Pitch', 'body' => 'Hello!'])->assertOk();
        $this->postJson('/api/admin/marketing/whatsapp/templates/' . $wt->json('data.id') . '/click')->assertOk()->assertJsonPath('click_count', 1);

        // 7. Email Marketing (Queued Campaign)
        $this->getJson('/api/admin/marketing/email')->assertOk()->assertJsonStructure(['templates', 'subscribers']);
        $et = $this->postJson('/api/admin/marketing/email/templates', ['name' => 'Promo', 'subject' => 'Hi', 'html_body' => '<p>Hello</p>'])->assertOk();
        $this->postJson('/api/admin/marketing/email/subscribers', ['name' => 'Test User', 'email' => 'test@ambons.in'])->assertStatus(201);
        $this->postJson('/api/admin/marketing/email/send-campaign', ['template_id' => $et->json('data.id')])->assertOk()->assertJsonStructure(['queued_count']);

        // 8. Brand Logos Marquee CRUD (0 dummy rows seeded)
        $this->getJson('/api/admin/marketing/brands')->assertOk()->assertJsonCount(0, 'data');
        $br = $this->postJson('/api/admin/marketing/brands', ['name' => 'Apex Pharmacy', 'sort_order' => 10, 'is_active' => true])->assertOk();
        $this->patchJson('/api/admin/marketing/brands/' . $br->json('data.id'), ['is_active' => false])->assertOk()->assertJsonPath('data.is_active', false);
        $this->deleteJson('/api/admin/marketing/brands/' . $br->json('data.id'))->assertOk();

        // 9. Client Reviews Marquee CRUD + AggregateRating JSON-LD on Homepage (0 dummy rows seeded)
        $this->getJson('/api/admin/marketing/reviews')->assertOk()->assertJsonCount(0, 'data');
        $rv = $this->postJson('/api/admin/marketing/reviews', [
            'client_name' => 'Amit Verma',
            'business_name' => 'Verma Medicos, Lucknow',
            'industry' => 'Medical',
            'rating' => 5,
            'review_text' => 'Fast delivery and clean admin panel.',
            'is_active' => true,
        ])->assertOk();
        $this->get('/')->assertOk()
            ->assertSee('Verma Medicos, Lucknow')
            ->assertSee('AggregateRating', false);
        $this->deleteJson('/api/admin/marketing/reviews/' . $rv->json('data.id'))->assertOk();
    }

    public function test_medium_style_blog_editor_image_upload_and_command_blocks(): void
    {
        $this->postJson('/api/admin/login', ['email' => $this->adminEmail, 'password' => $this->adminPass])->assertOk();

        // Upload inline/cover image via AJAX endpoint
        $fakeImg = \Illuminate\Http\UploadedFile::fake()->image('demo.png', 40, 40);
        $upload = $this->post('/api/admin/marketing/blogs/upload-image', ['image' => $fakeImg], ['Accept' => 'application/json'])
            ->assertOk();
        $imgUrl = $upload->json('url');
        $this->assertStringStartsWith('/uploads/blogs/', $imgUrl);

        // Save rich-HTML blog with aligned inline image, copyable command block, cover image, and FAQ
        $richHtml = '<h2>Install Ambons CLI</h2>'
            . '<figure class="blog-img" data-align="left"><img src="' . $imgUrl . '" alt="Demo"><figcaption>Aligned left</figcaption></figure>'
            . '<div class="cmd-block"><div class="cmd-head"><span>bash</span><button type="button" class="cmd-copy-btn"><span>Copy</span></button></div><pre>php artisan migrate --seed</pre></div>';

        $saved = $this->postJson('/api/admin/marketing/blogs', [
            'title' => 'Medium Editor Test Story',
            'category' => 'Engineering',
            'status' => 'published',
            'excerpt' => 'Testing aligned images and copyable commands.',
            'featured_image' => $imgUrl,
            'content' => $richHtml,
            'faq_json' => [['q' => 'Can readers copy commands?', 'a' => 'Yes, with one click.']],
        ])->assertOk();

        $slug = $saved->json('data.slug');
        $this->get('/blog/' . $slug)
            ->assertOk()
            ->assertSee('Medium Editor Test Story')
            ->assertSee('data-align="left"', false)
            ->assertSee('php artisan migrate --seed')
            ->assertSee('FAQPage');

        // Cleanup uploaded test file & blog
        $diskPath = public_path(ltrim($imgUrl, '/'));
        if (is_file($diskPath)) {
            @unlink($diskPath);
        }
        $this->deleteJson('/api/admin/marketing/blogs/' . $saved->json('data.id'))->assertOk();
    }

    public function test_whatsapp_247_webhook_live_inbox_and_reply(): void
    {
        config(['services.whatsapp.verify_token' => 'test-verify', 'services.whatsapp.app_secret' => 'test-secret']);
        // 1. Meta Webhook 24/7 verification handshake (unauthenticated)
        $this->get('/api/webhook/whatsapp?hub.mode=subscribe&hub.verify_token=test-verify&hub.challenge=CHALLENGE_OK')
            ->assertOk()
            ->assertSee('CHALLENGE_OK');

        // 2. Inbound message hits 24/7 webhook -> saved + 24/7 bot auto-replies
        $body = json_encode([
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'contacts' => [['wa_id' => '919911223344', 'profile' => ['name' => 'Lucknow Pharmacy']]],
                        'messages' => [['from' => '919911223344', 'id' => 'wamid.test1', 'text' => ['body' => 'Hi, website price kya hai?']]],
                    ],
                ]],
            ]],
        ]);
        $this->call('POST', '/api/webhook/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256=' . hash_hmac('sha256', $body, 'test-secret')], $body)
            ->assertOk()->assertJsonPath('processed', 1);

        // 3. Admin logs in, sees live inbox + 24/7 bot reply, and sends manual reply
        $this->postJson('/api/admin/login', ['email' => $this->adminEmail, 'password' => $this->adminPass])->assertOk();
        $inbox = $this->getJson('/api/admin/marketing/whatsapp/inbox')->assertOk();
        $conv = collect($inbox->json('conversations'))->firstWhere('phone', '+919911223344');
        $this->assertNotNull($conv);

        $thread = $this->getJson('/api/admin/marketing/whatsapp/conversations/' . $conv['id'] . '/messages')->assertOk();
        $messages = $thread->json('messages');
        $this->assertCount(2, $messages); // 1 inbound + 1 automatic 24/7 bot reply
        $this->assertEquals('customer', $messages[0]['sender_type']);
        $this->assertEquals('bot', $messages[1]['sender_type']);

        $this->postJson('/api/admin/marketing/whatsapp/conversations/' . $conv['id'] . '/reply', [
            'body' => 'Namaste! Hum 10 min mein call karte hain.',
        ])->assertOk()->assertJsonPath('data.sender_type', 'admin');

        // 4. Add & delete a 24/7 keyword auto-reply rule
        $rule = $this->postJson('/api/admin/marketing/whatsapp/auto-replies', [
            'keyword' => 'support,help',
            'reply_text' => 'Ambons 24/7 support is here to help!',
        ])->assertOk();
        $this->deleteJson('/api/admin/marketing/whatsapp/auto-replies/' . $rule->json('data.id'))->assertOk();
    }

    public function test_email_marketing_html_templates_niche_groups_and_header_footer_toggles(): void
    {
        $this->postJson('/api/admin/login', ['email' => $this->adminEmail, 'password' => $this->adminPass])->assertOk();

        // Email endpoint returns pre-made editable defaults + Scrolling Niche Strip categories
        $emailData = $this->getJson('/api/admin/marketing/email')->assertOk();
        $niches = $emailData->json('niches');
        $this->assertNotEmpty($niches);
        $this->assertContains('Other / General', $niches);
        $this->assertStringContainsString('{{email_logo}}', (string) $emailData->json('defaults.header_html'));

        // Save HTML template with Niche Category + Header ON + Signature ON + Footer OFF
        $tpl = $this->postJson('/api/admin/marketing/email/templates', [
            'name' => 'Medical Store Launch Pitch',
            'category' => $niches[0],
            'subject' => 'Launch your Medical Store website',
            'html_body' => '<h2>Hello {{name}}</h2><p>Ready in 48 hours.</p>',
            'include_header' => true,
            'include_signature' => true,
            'include_footer' => false,
        ])->assertOk();

        $model = \App\Models\EmailTemplate::findOrFail($tpl->json('data.id'));
        $assembled = \App\Services\EmailBuilderService::assembleHtml($model, 'Dr. Verma', 'verma@clinic.in');
        $this->assertStringContainsString('Hello Dr. Verma', $assembled);
        $this->assertStringContainsString('AMBONS', $assembled); // Header enabled
        $this->assertStringContainsString('Ambons Systems Team', $assembled); // Signature enabled
        $this->assertStringNotContainsString('Privacy Policy', $assembled); // Footer disabled for this template

        $this->deleteJson('/api/admin/marketing/email/templates/' . $model->id)->assertOk();
    }

    public function test_openai_website_chat_bot_config_and_control_file_upload(): void
    {
        $this->postJson('/api/admin/login', ['email' => $this->adminEmail, 'password' => $this->adminPass])->assertOk();

        // Fetch defaults
        $this->getJson('/api/admin/ai-bot')
            ->assertOk()
            ->assertJsonPath('model', 'gpt-4o-mini');

        // Save strict rules & knowledge
        $this->putJson('/api/admin/ai-bot', [
            'enabled' => false,
            'api_key' => 'sk-test-1234567890abcd',
            'model' => 'gpt-4o-mini',
            'temperature' => 0.1,
            'rules' => 'Answer strictly from Ambons knowledge only.',
            'knowledge' => 'Ambons Systems phone: +91 88845 60800',
            'fallback' => 'Please contact +91 88845 60800.',
        ])->assertOk()->assertJsonPath('config.has_api_key', true);

        // Upload .md control file
        $ctrlFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('rules.md', "# Ambons Pricing\nWebsite starts at ₹9,999.");
        $this->post('/api/admin/ai-bot/upload-knowledge', ['file' => $ctrlFile], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('knowledge', "# Ambons Pricing\nWebsite starts at ₹9,999.");

        // Public multi-turn /api/chat still saves lead & responds cleanly
        $this->postJson('/api/chat', [
            'message' => 'Medical store website chahiye',
            'history' => [['role' => 'user', 'content' => 'Hi']],
        ])->assertCreated()->assertJsonStructure(['id', 'reply', 'ai_powered']);
    }

    public function test_system_db_git_status_and_toggleable_admin_terminal(): void
    {
        $this->postJson('/api/admin/login', ['email' => $this->adminEmail, 'password' => $this->adminPass])->assertOk();

        // 1. DB & Git update status (Terminal is OFF by default for production safety)
        $this->getJson('/api/admin/system/status')
            ->assertOk()
            ->assertJsonPath('terminal_enabled', false)
            ->assertJsonStructure(['db' => ['driver', 'up_to_date', 'pending_count'], 'git' => ['commit_name', 'hash'], 'terminal_enabled']);

        // Blocked by default until enabled in Business Settings
        $this->postJson('/api/admin/system/terminal', ['preset' => 'migrate_status'])->assertStatus(403);

        // Enable terminal in Business Settings
        $this->putJson('/api/admin/system/terminal-toggle', ['enabled' => true])
            ->assertOk()
            ->assertJsonPath('terminal_enabled', true);

        // 2. Run preset & custom Artisan + non-Artisan commands when enabled
        $this->postJson('/api/admin/system/terminal', ['preset' => 'migrate_status'])
            ->assertOk()
            ->assertJsonPath('exit_code', 0);

        $this->postJson('/api/admin/system/terminal', ['command' => 'php artisan list --raw'])
            ->assertOk()
            ->assertJsonPath('exit_code', 0);

        // Non-Artisan shell command (php -v) also works in Live Terminal
        $this->postJson('/api/admin/system/terminal', ['command' => 'php -v'])
            ->assertOk()
            ->assertJsonPath('exit_code', 0);

        // Destructive commands are safely blocked
        $this->postJson('/api/admin/system/terminal', ['command' => 'migrate:fresh'])
            ->assertStatus(422);

        // 3. Disable terminal from Business Settings -> backend enforces 403
        $this->putJson('/api/admin/system/terminal-toggle', ['enabled' => false])
            ->assertOk()
            ->assertJsonPath('terminal_enabled', false);

        $this->postJson('/api/admin/system/terminal', ['preset' => 'cache_clear'])
            ->assertStatus(403);

        // Re-disable terminal for clean production state
        $this->putJson('/api/admin/system/terminal-toggle', ['enabled' => false])
            ->assertOk()
            ->assertJsonPath('terminal_enabled', false);

        // 4. Real Email Inbox webhook + inbox list + direct reply
        \App\Models\MarketingSetting::setVal('inbound_email_secret', 'mail-secret', true, 'email');
        $this->postJson('/api/webhook/email?secret=mail-secret', [
            'from_name' => 'Test Client',
            'from_email' => 'client@testbiz.in',
            'subject' => 'Website Inquiry',
            'text' => 'Need an e-commerce store.',
        ])->assertCreated();

        $inbox = $this->getJson('/api/admin/marketing/email/inbox?folder=inbox')->assertOk();
        $this->assertNotEmpty($inbox->json('messages'));

        $sent = $this->postJson('/api/admin/marketing/email/inbox/send', [
            'to_email' => 'client@testbiz.in',
            'subject' => 'Re: Website Inquiry',
            'body_html' => '<p>Thanks! We will call you shortly.</p>',
        ])->assertCreated();
        $this->deleteJson('/api/admin/marketing/email/inbox/' . $sent->json('data.id'))->assertOk();
    }

    public function test_security_audit_auth_headers_profile_and_xss_protection(): void
    {
        // Unauthenticated admin APIs must return 401
        $this->getJson('/api/admin/content')->assertStatus(401);
        $this->getJson('/api/admin/profile')->assertStatus(401);
        $this->postJson('/api/admin/system/terminal', ['preset' => 'cache_clear'])->assertStatus(401);

        // Wrong password must fail with 401
        $this->postJson('/api/admin/login', [
            'email' => $this->adminEmail,
            'password' => 'wrong-password',
        ])->assertStatus(401);

        // Admin HTML must carry noindex + security headers
        $this->get('/admin')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        // Login with real credentials & test Admin Profile CRUD + Avatar upload
        $this->postJson('/api/admin/login', [
            'email' => $this->adminEmail,
            'password' => $this->adminPass,
        ])->assertOk();

        $this->putJson('/api/admin/profile', [
            'name' => 'Ambons Super Admin',
            'email' => $this->adminEmail,
            'phone' => '+91 88845 60800',
            'role' => 'Founder & Admin',
            'bio' => 'Managing Ambons Systems',
        ])->assertOk()->assertJsonPath('profile.name', 'Ambons Super Admin');

        $fakeAvatar = \Illuminate\Http\UploadedFile::fake()->create('admin.png', 10, 'image/png');
        $av = $this->post('/api/admin/profile/avatar', ['avatar' => $fakeAvatar], ['Accept' => 'application/json'])
            ->assertOk();
        $avPath = public_path(ltrim((string) $av->json('avatar_path'), '/'));
        if (is_file($avPath)) @unlink($avPath);

        // Stored XSS check on blog save
        $xssBlog = $this->postJson('/api/admin/marketing/blogs', [
            'title' => 'XSS Security Check',
            'status' => 'published',
            'content' => '<p>Safe text</p><script>alert(1)</script><a href="javascript:alert(2)" onclick="evil()">Link</a>',
        ])->assertOk();
        $savedContent = (string) $xssBlog->json('data.content');
        $this->assertStringNotContainsString('<script', $savedContent);
        $this->assertStringNotContainsString('onclick=', $savedContent);
        $this->assertStringNotContainsString('javascript:', $savedContent);
        $this->deleteJson('/api/admin/marketing/blogs/' . $xssBlog->json('data.id'))->assertOk();
    }
}

