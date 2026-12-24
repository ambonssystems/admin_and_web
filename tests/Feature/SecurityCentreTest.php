<?php

namespace Tests\Feature;

use App\Services\Security;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SecurityCentreTest extends TestCase
{
    use RefreshDatabase;

    private function fromIp(string $ip)
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip]);
    }

    public function test_attacks_are_noted_and_repeat_offenders_blocked(): void
    {
        for ($i = 0; $i < 30; $i++) $this->fromIp('8.8.4.4')->get('/.env')->assertNotFound();
        $this->assertSame(30, DB::table('security_events')->where('kind', 'probe')->count());
        $this->fromIp('8.8.4.4')->get('/login')->assertForbidden();
        $this->fromIp('8.8.8.8')->get('/login')->assertOk();
    }

    public function test_every_wrong_try_is_noted_grouped_and_mistakes_never_block(): void
    {
        for ($i = 0; $i < 35; $i++) $this->fromIp('8.8.4.4')->get('/no-such-page')->assertNotFound();
        $this->assertFalse(Security::blocked('8.8.4.4'));
        $admin = fn () => $this->fromIp('8.8.8.8')->withSession(['ambons_admin_logged_in' => true]);
        $admin()->getJson('/api/admin/security?kind=not_found')->assertOk()->assertJsonCount(1, 'events')->assertJsonPath('events.0.n', 35);
        $admin()->getJson('/api/admin/security?kind=x')->assertStatus(422);
        $admin()->getJson('/api/admin/security/summary')->assertOk()->assertJsonPath('count', 0);
        $this->fromIp('8.8.4.4')->get('/.env');
        $admin()->getJson('/api/admin/security/summary')->assertJsonPath('count', 1);
    }

    public function test_only_an_admin_sees_the_log_blocks_and_cleans(): void
    {
        $this->getJson('/api/admin/security')->assertUnauthorized();
        $this->getJson('/api/admin/system-health')->assertUnauthorized();
        $admin = fn () => $this->fromIp('8.8.8.8')->withSession(['ambons_admin_logged_in' => true]);
        $admin()->postJson('/api/admin/security/block', ['ip' => '8.8.8.8'])->assertStatus(422);   // not yourself
        $admin()->postJson('/api/admin/security/block', ['ip' => 'x'])->assertStatus(422);
        $admin()->postJson('/api/admin/security/block', ['ip' => '1.2.3.4'])->assertOk();
        $this->assertTrue(Security::blocked('1.2.3.4'));
        $admin()->getJson('/api/admin/security')->assertOk()->assertJsonPath('blocked.0.ip', '1.2.3.4');
        $admin()->getJson('/api/admin/system-health')->assertOk()->assertJsonStructure(['numbers', 'rows', 'setup', 'advice']);
        $admin()->postJson('/api/admin/system-health/clean')->assertOk();
    }
}
