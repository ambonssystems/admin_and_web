<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Services\PartnerOtp;
use App\Services\StoreAuth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StoreLoginTest extends TestCase
{
    use RefreshDatabase;

    private function store(): Store
    {
        Mail::fake();

        return Store::create(['store_name' => 'S', 'owner_name' => 'O', 'mobile' => '9765400099', 'email' => 'o@example.com', 'city' => 'Lucknow', 'status' => 'approved', 'site_status' => 'live', 'setup_done_at' => now()]);
    }

    public function test_the_first_login_is_by_code_and_later_ones_by_password(): void
    {
        $s = $this->store();
        $this->postJson('/login/code', ['identifier' => 'o@example.com'])->assertOk()->assertJsonStructure(['token']);
        $this->withSession(['store_id' => $s->id, 'otp_login' => $s->id])->post('/store/account/password', ['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->withSession(['store_id' => $s->id])->post('/store/account/password', ['password' => 'medical12', 'password_confirmation' => 'medical12'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('medical12', $s->fresh()->password));
        $this->assertFalse((bool) $s->fresh()->two_factor);
        $this->flushSession();

        $this->postJson('/login/code', ['identifier' => 'o@example.com'])->assertExactJson(['password' => true]);   // no mail
        $this->postJson('/login/password', ['identifier' => 'o@example.com', 'password' => 'nope12345'])->assertStatus(422);
        $this->postJson('/login/password', ['identifier' => 'o@example.com', 'password' => 'medical12'])->assertOk()->assertJsonStructure(['redirect']);
        $this->assertSame($s->id, session('store_id'));
    }

    public function test_changing_the_password_needs_the_old_one_unless_a_code_was_just_used(): void
    {
        $s = $this->store();
        $s->forceFill(['password' => Hash::make('medical12')])->save();
        $new = ['password' => 'another34', 'password_confirmation' => 'another34'];
        $this->withSession(['store_id' => $s->id])->post('/store/account/password', $new)->assertSessionHasErrors('current');
        $this->withSession(['store_id' => $s->id, 'otp_login' => $s->id])->post('/store/account/password', $new)->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('store_auth_events')->where('kind', 'reset')->count());
        $this->assertStringStartsWith('Real', StoreAuth::report(7)[0]['verdict']);
    }

    public function test_two_step_login_asks_for_a_code_after_the_password(): void
    {
        $s = $this->store();
        $s->forceFill(['password' => Hash::make('medical12'), 'two_factor' => true])->save();
        $this->postJson('/login/password', ['identifier' => 'o@example.com', 'password' => 'medical12'])->assertOk()->assertJsonStructure(['token'])->assertJsonMissing(['redirect']);
        $this->assertNull(session('store_id'));
    }

    public function test_guessing_is_stopped_and_shown_as_an_attack(): void
    {
        $s = $this->store();
        $s->forceFill(['password' => Hash::make('medical12')])->save();
        for ($i = 0; $i < 5; $i++) $this->postJson('/login/password', ['identifier' => 'o@example.com', 'password' => 'wrong' . $i])->assertStatus(422);
        $this->postJson('/login/password', ['identifier' => 'o@example.com', 'password' => 'medical12'])->assertStatus(429);
        $this->assertStringStartsWith('Possible attack', StoreAuth::report(7)[0]['verdict']);
    }
}
