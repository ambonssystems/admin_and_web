<?php

namespace Tests\Feature;

use App\Services\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolicyHtmlTest extends TestCase
{
    use RefreshDatabase;

    public function test_sanitizer_keeps_docs_formatting_and_drops_the_rest(): void
    {
        $in = '<b style="font-weight:normal"><h1 style="x"><span style="font-weight:700">Title</span></h1><p><span style="font-weight:700">Bold</span> <span style="font-style:italic">it</span> <a href="https://a.com" onclick="x()">l</a></p><ul><li><p>one</p></li></ul></b><script>alert(1)</script><img src=x onerror=alert(1)><a href="javascript:alert(1)">bad</a>';
        $out = HtmlSanitizer::clean($in);
        $this->assertStringContainsString('<h2>Title</h2>', $out);
        $this->assertStringContainsString('<strong>Bold</strong>', $out);
        $this->assertStringContainsString('<em>it</em>', $out);
        $this->assertStringContainsString('<ul><li>one</li></ul>', $out);
        foreach (['script', 'onerror', 'onclick', 'javascript', '<img', 'style='] as $bad) $this->assertStringNotContainsString($bad, $out);
    }

    public function test_admin_saves_and_public_pages_render_sanitized_html(): void
    {
        $this->putJson('/api/admin/user-policy', ['html' => '<p>x</p>'])->assertUnauthorized();
        $admin = $this->withSession(['ambons_admin_logged_in' => true]);
        $admin->putJson('/api/admin/user-policy', ['html' => '<h2>Rules</h2><p onclick="x()">Be kind <script>alert(1)</script></p>'])->assertOk();
        $this->get('/user-policy')->assertOk()->assertSee('<h2>Rules</h2>', false)->assertDontSee('onclick', false)->assertDontSee('alert(1)', false);
        $admin->putJson('/api/admin/partners/terms', ['html' => '<h2>1. Terms</h2><p>Text</p>', 'version' => '2'])->assertOk();
        $this->get('/partner-terms')->assertOk()->assertSee('<h2>1. Terms</h2>', false)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
