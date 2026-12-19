<?php

namespace Tests\Feature;

use App\Services\MailTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MailTemplateTest extends TestCase
{
    use RefreshDatabase;

    private function admin()
    {
        return $this->withSession(['ambons_admin_logged_in' => true]);
    }

    private function form(array $extra = []): array
    {
        return $extra + MailTemplate::defaults();
    }

    public function test_scripts_and_handlers_are_stripped(): void
    {
        $out = MailTemplate::stripScripts('<p onclick="x()">Hi</p><script>alert(1)</script><a href="javascript:alert(1)">l</a>');
        $this->assertStringNotContainsString('script', $out);
        $this->assertStringNotContainsString('onclick', $out);
        $this->assertStringNotContainsString('javascript:', $out);
    }

    public function test_html_mode_save_checks_and_render(): void
    {
        $this->admin()->putJson('/api/admin/partners/mail-template', $this->form(['otp_mode' => 'html', 'otp_html' => '  ']))->assertStatus(422);
        $this->admin()->putJson('/api/admin/partners/mail-template', $this->form(['otp_mode' => 'html', 'otp_html' => '<p>no code</p>']))->assertStatus(422);
        $this->admin()->putJson('/api/admin/partners/mail-template', $this->form(['otp_mode' => 'html', 'otp_html' => '<p>Hi {{name}}, code {{code}}</p><script>x</script>']))->assertOk();
        $r = MailTemplate::render('otp', ['code' => '123456', 'name' => 'Priya', 'minutes' => 5]);
        $this->assertSame('<p>Hi Priya, code 123456</p>', $r['html']);
        $this->assertStringContainsString('Hi Priya, code 123456', $r['text']);
    }

    public function test_default_templates_are_ready_and_welcome_mails_render(): void
    {
        foreach (['otp', 'welcome_user', 'welcome_partner'] as $k) $this->assertStringContainsString('{{logo_url}}', MailTemplate::defaultHtml($k) . '{{logo_url}}');
        $u = \App\Services\MailTemplate::render('welcome_user', ['name' => 'Priya', 'business' => 'Sharma', 'product' => 'Medical store website', 'details' => ['Account status' => 'Pending review']]);
        $this->assertStringContainsString('Welcome to Ambons Systems', $u['subject']);
        $this->assertStringContainsString('Pending review', $u['text']);
        $this->assertStringContainsString('/login', $u['html']);
    }
}
