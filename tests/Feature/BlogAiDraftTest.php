<?php

namespace Tests\Feature;

use App\Models\MarketingSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BlogAiDraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_draft_needs_admin_and_a_key_and_cleans_the_html(): void
    {
        $this->postJson('/api/admin/marketing/blogs/ai-draft', ['topic' => 'Stock'])->assertStatus(401);
        $this->withSession(['ambons_admin_logged_in' => true]);
        $this->postJson('/api/admin/marketing/blogs/ai-draft', ['topic' => 'Stock'])->assertStatus(422);
        MarketingSetting::setVal('openai_api_key', 'sk-test', true, 'openai');
        Http::fake(['api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => "```json\n" . json_encode(['title' => 'T', 'excerpt' => 'E', 'content' => '<h2>Hi</h2><script>x()</script><p onclick="x()">Body</p>']) . "\n```"]]]])]);
        $r = $this->postJson('/api/admin/marketing/blogs/ai-draft', ['topic' => 'Stock'])->assertOk()->assertJsonPath('title', 'T');
        $this->assertStringContainsString('<p>Body</p>', $r->json('content'));
        $this->assertStringNotContainsString('script', $r->json('content'));
    }
}
