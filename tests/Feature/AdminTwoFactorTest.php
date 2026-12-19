<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Services\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private ?AdminUser $adm = null;
    private ?string $pw = null;

    private function pass(): string
    {
        return $this->pw ??= 'Pw-' . Str::random(20);
    }

    private function admin(): AdminUser
    {
        return $this->adm ??= AdminUser::factory()->create(['password' => Hash::make($this->pass())]);
    }

    private function signIn(): void
    {
        $this->postJson('/api/admin/login', ['email' => $this->admin()->email, 'password' => $this->pass()])->assertOk()->assertJson(['authenticated' => true]);
    }

    private function enrol(): array
    {
        $this->signIn();
        $secret = $this->postJson('/api/admin/2fa/setup')->assertOk()->json('secret');
        $codes = $this->postJson('/api/admin/2fa/confirm', ['code' => Totp::code($secret, Totp::step())])->assertOk()->json('recovery_codes');
        $this->postJson('/api/admin/logout');
        return [$secret, $codes];
    }

    public function test_totp_matches_rfc6238_vector(): void
    {
        $secret = Totp::base32Encode('12345678901234567890');
        $this->assertSame('287082', Totp::code($secret, intdiv(59, 30)));
        $this->assertNotNull(Totp::verify($secret, '287082', 59));
        $this->assertNull(Totp::verify($secret, '000000', 59));
    }

    public function test_off_by_default_and_login_needs_only_password(): void
    {
        $this->signIn();
        $this->getJson('/api/admin/2fa')->assertOk()->assertJson(['enabled' => false, 'configured' => false]);
    }

    public function test_enable_requires_a_valid_code_before_it_is_saved(): void
    {
        $this->signIn();
        $this->postJson('/api/admin/2fa/setup')->assertOk();
        $this->postJson('/api/admin/2fa/confirm', ['code' => '000000'])->assertStatus(422);
        $a = $this->admin()->fresh();
        $this->assertFalse($a->two_factor_configured);
        $this->assertFalse($a->two_factor_enabled);
        $this->postJson('/api/admin/2fa/enable', ['password' => $this->pass()])->assertStatus(409);
    }

    public function test_reopening_setup_reuses_the_same_secret(): void
    {
        $this->signIn();
        $first = $this->postJson('/api/admin/2fa/setup')->json('secret');
        $second = $this->postJson('/api/admin/2fa/setup')->json('secret');
        $this->assertSame($first, $second);
        $this->assertSame(1, AdminUser::count());
    }

    public function test_enrol_then_login_asks_for_code(): void
    {
        [$secret] = $this->enrol();
        $this->postJson('/api/admin/login', ['email' => $this->admin()->email, 'password' => $this->pass()])->assertOk()->assertJson(['two_factor' => true])->assertJsonMissing(['authenticated' => true]);
        $this->getJson('/api/admin/2fa')->assertStatus(401);
        $this->postJson('/api/admin/login/2fa', ['code' => Totp::code($secret, Totp::step() + 1)])->assertOk()->assertJson(['authenticated' => true]);
        $this->getJson('/api/admin/2fa')->assertOk();
    }

    public function test_wrong_code_is_refused_and_rate_limited(): void
    {
        [$secret] = $this->enrol();
        $this->postJson('/api/admin/login', ['email' => $this->admin()->email, 'password' => $this->pass()]);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/admin/login/2fa', ['code' => '111111'])->assertStatus(422);
        }
        $this->postJson('/api/admin/login/2fa', ['code' => Totp::code($secret, Totp::step())])->assertStatus(429);
        $this->getJson('/api/admin/2fa')->assertStatus(401);
    }

    public function test_a_used_code_cannot_be_replayed(): void
    {
        [$secret] = $this->enrol(); // enrolment consumed the current step
        $this->postJson('/api/admin/login', ['email' => $this->admin()->email, 'password' => $this->pass()]);
        $this->postJson('/api/admin/login/2fa', ['code' => Totp::code($secret, Totp::step())])->assertStatus(422);
    }

    public function test_recovery_code_works_once(): void
    {
        [, $codes] = $this->enrol();
        $this->postJson('/api/admin/login', ['email' => $this->admin()->email, 'password' => $this->pass()]);
        $this->postJson('/api/admin/login/2fa', ['code' => $codes[0]])->assertOk()->assertJson(['authenticated' => true]);
        $this->postJson('/api/admin/logout');
        $this->postJson('/api/admin/login', ['email' => $this->admin()->email, 'password' => $this->pass()]);
        $this->postJson('/api/admin/login/2fa', ['code' => $codes[0]])->assertStatus(422);
        $this->assertSame(7, count($this->admin()->fresh()->two_factor_recovery_codes));
    }

    public function test_disable_and_reenable_keep_one_secret_and_never_re_enrol(): void
    {
        [$secret] = $this->enrol();
        $this->signIn2fa($secret);
        $this->postJson('/api/admin/2fa/disable', ['password' => 'wrong-password'])->assertStatus(422);
        $this->postJson('/api/admin/2fa/disable', ['password' => $this->pass()])->assertOk()->assertJson(['enabled' => false, 'configured' => true]);
        $this->assertSame($secret, $this->admin()->fresh()->two_factor_secret);
        $this->postJson('/api/admin/2fa/setup')->assertStatus(409); // no new QR for a configured admin
        $this->postJson('/api/admin/2fa/enable', ['password' => $this->pass()])->assertOk()->assertJson(['enabled' => true]);
        $this->assertSame($secret, $this->admin()->fresh()->two_factor_secret);
        $this->assertSame(1, AdminUser::count());
    }

    public function test_disabled_two_factor_means_password_only_login(): void
    {
        [$secret] = $this->enrol();
        $this->signIn2fa($secret);
        $this->postJson('/api/admin/2fa/disable', ['password' => $this->pass()])->assertOk();
        $this->postJson('/api/admin/logout');
        $this->signIn();
    }

    public function test_explicit_reset_is_the_only_way_to_a_new_secret(): void
    {
        [$secret] = $this->enrol();
        $this->signIn2fa($secret);
        $this->postJson('/api/admin/2fa/reset', ['password' => $this->pass()])->assertOk()->assertJson(['configured' => false, 'enabled' => false]);
        $new = $this->postJson('/api/admin/2fa/setup')->json('secret');
        $this->assertNotSame($secret, $new);
    }

    public function test_remembered_device_skips_the_code_and_is_dropped_on_disable(): void
    {
        [$secret] = $this->enrol();
        $this->postJson('/api/admin/login', ['email' => $this->admin()->email, 'password' => $this->pass()]);
        $r = $this->postJson('/api/admin/login/2fa', ['code' => Totp::code($secret, Totp::step() + 1), 'remember' => true])->assertOk();
        $cookie = collect($r->headers->getCookies())->first(fn ($c) => $c->getName() === 'ambons_admin_td');
        $this->assertNotNull($cookie);
        $this->assertSame(1, DB::table('admin_trusted_devices')->count());
        $this->postJson('/api/admin/logout');
        $this->flushSession();

        $this->call('POST', '/api/admin/login', [], ['ambons_admin_td' => $cookie->getValue()], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], json_encode(['email' => $this->admin()->email, 'password' => $this->pass()]))
            ->assertOk()->assertJson(['authenticated' => true]);

        $this->postJson('/api/admin/2fa/disable', ['password' => $this->pass()])->assertOk();
        $this->assertSame(0, DB::table('admin_trusted_devices')->count());
    }

    public function test_unknown_cookie_does_not_trust_a_device(): void
    {
        $this->enrol();
        $this->withUnencryptedCookie('ambons_admin_td', 'not-a-real-token')
            ->postJson('/api/admin/login', ['email' => $this->admin()->email, 'password' => $this->pass()])->assertJson(['two_factor' => true]);
    }

    private function signIn2fa(string $secret): void
    {
        $this->postJson('/api/admin/login', ['email' => $this->admin()->email, 'password' => $this->pass()]);
        $this->postJson('/api/admin/login/2fa', ['code' => Totp::code($secret, Totp::step() + 1)])->assertOk();
    }

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('x');
    }

    public function test_no_admin_is_ever_created_by_itself(): void
    {
        $this->assertSame(0, AdminUser::count());
        $this->get('/admin')->assertOk();
        $this->postJson('/api/admin/login', ['email' => 'anyone@example.com', 'password' => 'whatever-123'])->assertStatus(401);
        $this->getJson('/api/admin/profile')->assertStatus(401);
        $this->assertSame(0, AdminUser::count());
    }
}
