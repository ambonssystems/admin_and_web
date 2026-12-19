<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Services\PartnerOtp;
use App\Services\PartnerTerms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PartnerConsentTest extends TestCase
{
    use RefreshDatabase;

    private function partner(bool $accepted = false): Partner
    {
        $p = Partner::create(['public_token' => str_repeat('a', 40), 'name' => 'P', 'mobile' => '9899900002', 'email' => 'p@example.com',
            'state' => 'Karnataka', 'district' => 'Bengaluru Urban', 'km_range' => 10, 'id_type' => 'aadhaar', 'status' => 'pending']);
        if ($accepted) PartnerTerms::record($p, request());

        return $p;
    }

    /** Real OTP login: issue a code, then verify it through the real endpoints. */
    private function otpLogin(Partner $p)
    {
        $r = PartnerOtp::issue('login', $p->email, $p->mobile, '127.0.0.1', $p->name);
        $row = DB::table('partner_otps')->where('token', $r['token'])->first();
        for ($i = 0; $i < 1000000; $i++) {
            $c = str_pad((string) $i, 6, '0', STR_PAD_LEFT);
            if (hash_equals($row->code_hash, hash_hmac('sha256', $r['token'] . '|' . $c, config('app.key')))) break;
        }

        return $this->postJson('/login/verify', ['token' => $r['token'], 'code' => $c]);
    }

    public function test_login_without_consent_fails_and_issues_no_session(): void
    {
        $p = $this->partner();
        $this->otpLogin($p)->assertStatus(403)->assertJsonPath('message', 'Your account is missing the partner terms consent. Please contact support.');
        $this->assertNull(session('partner_id'));
        $this->get('/partner/account')->assertRedirect(route('partner.login'));
    }

    public function test_no_accept_step_exists(): void
    {
        $this->get('/partner/terms/step')->assertNotFound();
        $this->post('/partner/terms/accept', ['accept_terms' => '1'])->assertNotFound();
        $this->assertDatabaseCount('partner_term_acceptances', 0);
    }

    public function test_consented_partner_logs_in_and_gets_dashboard(): void
    {
        $p = $this->partner(true);
        $this->otpLogin($p)->assertOk()->assertJsonPath('redirect', route('partner.account'));
        $this->assertSame($p->id, session('partner_id'));
        $this->get('/partner/account')->assertOk();
    }

    public function test_forged_session_without_consent_is_blocked_on_every_partner_route_and_api(): void
    {
        $p = $this->partner();   // session set by hand, no consent row
        // brand-new routes that only sit in the default web group: covered with no per-route middleware
        \Illuminate\Support\Facades\Route::middleware('web')->group(function () {
            \Illuminate\Support\Facades\Route::get('/api/partner/anything', fn () => ['secret' => 1]);
            \Illuminate\Support\Facades\Route::post('/partner/anything-new', fn () => ['secret' => 1]);
        });
        foreach (['/partner/account', '/partner/status/' . $p->public_token, '/api/partner/anything'] as $url) {
            $this->withSession(['partner_id' => $p->id])->getJson($url)->assertStatus(403);
        }
        $this->withSession(['partner_id' => $p->id])->get('/partner/account')->assertRedirect(route('partner.login'));
        $this->withSession(['partner_id' => $p->id])->get('/partner/status/' . $p->public_token)->assertRedirect(route('partner.login'));
        $this->getJson('/api/partner/anything')->assertStatus(401);
        $this->post('/partner/anything-new')->assertRedirect(route('partner.login'));   // new routes under /partner are covered by default
    }

    public function test_consent_is_removed_then_existing_session_is_cut(): void
    {
        $p = $this->partner(true);
        $this->withSession(['partner_id' => $p->id])->get('/partner/account')->assertOk();
        DB::table('partner_term_acceptances')->delete();
        $this->withSession(['partner_id' => $p->id])->getJson('/partner/account')->assertStatus(403);
    }

    public function test_signup_without_consent_is_rejected_and_creates_no_partner(): void
    {
        $res = $this->postJson('/become-a-partner', ['name' => 'A B', 'mobile' => '9876543211', 'email' => 'termscheck@outlook.com', 'state' => 'Karnataka', 'district' => 'Bengaluru Urban', 'km_range' => 10, 'otp_token' => 'x']);
        $res->assertStatus(422);
        $this->assertSame(0, Partner::count());
    }

    public function test_partner_and_consent_are_saved_in_one_transaction(): void
    {
        $src = file_get_contents(app_path('Http/Controllers/PartnerController.php'));
        $this->assertMatchesRegularExpression('/DB::transaction\(.*Partner::create.*PartnerTerms::record/s', $src);
        $p = $this->partner(true);
        $row = DB::table('partner_term_acceptances')->where('partner_id', $p->id)->first();
        $this->assertSame('1', $row->version);
        $this->assertNotNull($row->accepted_at);
    }

    public function test_admin_can_save_terms_version_and_text(): void
    {
        $this->withSession(['ambons_admin_logged_in' => true])->putJson('/api/admin/partners/terms', ['version' => '5', 'html' => '<p>x</p>'])->assertOk();
        $this->assertSame('5', PartnerTerms::version());
        $this->getJson('/api/admin/partners/terms')->assertOk();
    }
}
