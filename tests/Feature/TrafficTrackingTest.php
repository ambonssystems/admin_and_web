<?php

namespace Tests\Feature;

use App\Services\Fingerprint;
use App\Services\TrafficGuard;
use App\Services\TrafficSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TrafficTrackingTest extends TestCase
{
    use RefreshDatabase;

    private const CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36';

    private function hit(array $d, string $ua = self::CHROME)
    {
        return $this->withHeader('User-Agent', $ua)->postJson('/api/track', $d + ['session_id' => 's1', 'event_type' => 'pageview', 'page_url' => '/', 'consent' => true, 'consent_level' => 'default', 'visitor_id' => 'vis-0123456789ab']);
    }

    public function test_sources_are_named_and_grouped(): void
    {
        $own = 'ambons.test';
        $cases = [
            [null, 'https://l.facebook.com/l.php?u=1', 'Facebook', 'Facebook'], ['google', null, 'Google Search', 'Google'],
            [null, 'https://www.google.com/', 'Google Search', 'Google'], [null, 'https://chatgpt.com/', 'ChatGPT', 'AI tools'],
            [null, 'https://www.perplexity.ai/search', 'Perplexity', 'AI tools'], [null, 'https://gemini.google.com/app', 'Gemini', 'AI tools'],
            ['chatgpt.com', null, 'ChatGPT', 'AI tools'], [null, 'https://www.instagram.com/', 'Instagram', 'Other social'],
            [null, 'https://t.co/x', 'X (Twitter)', 'Other social'], [null, 'https://blog.example.org/post', 'Referral sites', 'Referral sites'],
            ['spring_sale', null, 'UTM campaigns', 'Referral sites'], [null, 'direct', 'Direct', 'Direct'], [null, 'https://ambons.test/x', 'Direct', 'Direct'],
        ];
        foreach ($cases as [$utm, $ref, $label, $group]) {
            $this->assertSame($label, TrafficSource::label($utm, $ref, $own), json_encode([$utm, $ref]));
            $this->assertSame($group, TrafficSource::group($label));
        }
    }

    public function test_humans_are_tracked_and_bots_go_to_waste(): void
    {
        $this->hit([])->assertStatus(201);
        $this->assertSame(1, DB::table('analytics_events')->count());
        $this->assertSame(1, DB::table('visitors')->count());

        $this->hit(['session_id' => 's2'], 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')->assertOk();
        $this->hit(['session_id' => 's3', 'bs' => ['webdriver']])->assertOk();
        $this->assertSame(1, DB::table('analytics_events')->count());
        $this->assertSame(['bot', 'bot'], DB::table('waste_leads')->orderBy('id')->pluck('kind')->all());
        $this->assertSame(1, DB::table('visitors')->count());
    }

    public function test_session_without_interaction_is_moved_to_waste(): void
    {
        $this->hit(['session_id' => 's9', 'visitor_id' => 'vis-bot-00000001'])->assertStatus(201);
        $this->hit(['session_id' => 's9', 'visitor_id' => 'vis-bot-00000001', 'event_type' => 'page_exit', 'interacted' => false, 'duration' => 2])->assertOk();
        $this->assertSame(0, DB::table('analytics_events')->count());
        $this->assertSame(0, DB::table('visitors')->count());
        $this->assertSame('no mouse, scroll or touch before leaving', DB::table('waste_leads')->value('reasons'));

        $this->hit(['session_id' => 's10', 'visitor_id' => 'vis-human-000001'])->assertStatus(201);
        $this->hit(['session_id' => 's10', 'visitor_id' => 'vis-human-000001', 'event_type' => 'page_exit', 'interacted' => true, 'duration' => 2])->assertStatus(201);
        $this->assertSame(2, DB::table('analytics_events')->count());
    }

    public function test_timezone_country_lookup_and_fingerprint_recovers_visitor_after_cookie_loss(): void
    {
        $this->assertSame('IN', TrafficGuard::tzCountry('Asia/Kolkata'));
        $this->assertSame('IN', TrafficGuard::tzCountry('Asia/Calcutta'));
        $this->assertNull(TrafficGuard::tzCountry('Nope/Zone'));

        $sig = array_fill_keys(Fingerprint::CODES, '1') + ['UA' => 'x'];
        $this->postJson('/api/track/fp', ['visitor_id' => 'vis-old-0000001', 'signals' => $sig])->assertStatus(422); // no consent
        $this->postJson('/api/track/fp', ['consent' => true, 'visitor_id' => 'vis-old-0000001', 'signals' => ['TZ' => 'x']])->assertStatus(422);
        $this->postJson('/api/track/fp', ['consent' => true, 'visitor_id' => 'vis-old-0000001', 'signals' => $sig])->assertOk()->assertJson(['visitor_id' => 'vis-old-0000001']);
        DB::table('visitors')->insert(['visitor_id' => 'vis-old-0000001', 'first_seen' => now(), 'last_seen' => now(), 'visits' => 2, 'created_at' => now(), 'updated_at' => now()]);
        // cleared cookie: new random id, same device, comes back as the old visitor
        $this->postJson('/api/track/fp', ['consent' => true, 'visitor_id' => 'vis-new-0000002', 'signals' => $sig])->assertOk()->assertJson(['visitor_id' => 'vis-old-0000001']);
        // a different device keeps its own id
        $other = ['GPU' => 'other'] + $sig;
        $this->postJson('/api/track/fp', ['consent' => true, 'visitor_id' => 'vis-new-0000003', 'signals' => $other])->assertOk()->assertJson(['visitor_id' => 'vis-new-0000003']);
        $this->assertSame(2, DB::table('visitor_fingerprints')->count());
    }

    public function test_chat_message_from_a_crawler_is_kept_as_waste(): void
    {
        $this->withHeader('User-Agent', 'python-requests/2.31')->postJson('/api/chat', ['message' => 'buy pills'])->assertStatus(201);
        $this->assertSame(0, DB::table('chat_leads')->count());
        $this->assertSame('chat_lead', DB::table('waste_leads')->value('source_type'));
    }

    public function test_admin_endpoints_show_sources_fingerprint_and_quality(): void
    {
        $this->hit(['referrer' => 'https://chatgpt.com/', 'utm_campaign' => 'diwali', 'utm_source' => 'direct', 'language' => 'en-IN'])->assertStatus(201);
        $this->hit(['session_id' => 's5', 'page_url' => '/b', 'referrer' => 'https://l.facebook.com/'])->assertStatus(201);
        $this->hit(['session_id' => 'b1'], 'curl/8.0')->assertOk();
        Fingerprint::resolve('vis-0123456789ab', array_fill_keys(Fingerprint::CODES, 'v'));
        $a = $this->withSession(['ambons_admin_logged_in' => true]);

        $q = $a->getJson('/api/admin/marketing/traffic-quality?days=7')->assertOk()->json();
        $this->assertSame([2, 1, 0], [$q['human'], $q['bot'], $q['vpn']]);
        $t = $a->getJson('/api/admin/marketing/traffic-sources?days=7')->assertOk()->json();
        $this->assertSame(['Facebook', 'AI tools'], collect($t['groups'])->where('visits', 1)->pluck('name')->values()->all() ?: []);
        $this->assertSame('diwali', $t['campaigns'][0]['campaign']);
        $list = $a->getJson('/api/admin/marketing/visitors')->assertOk()->json('visitors.0');
        $this->assertNotNull($list['fp']);
        $one = $a->getJson('/api/admin/marketing/visitors/vis-0123456789ab')->assertOk()->json();
        $this->assertCount(2, $one['visits']);
        $this->assertSame('v', $one['fingerprint']['signals']['GPU']);
    }
}
