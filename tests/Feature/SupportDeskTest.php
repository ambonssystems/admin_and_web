<?php

namespace Tests\Feature;

use App\Models\HelpTicket;
use App\Models\Store;
use App\Models\SupportStaff;
use App\Services\Support;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SupportDeskTest extends TestCase
{
    use RefreshDatabase;

    private function store(): Store
    {
        return Store::create(['store_name' => 'Desk Shop', 'owner_name' => 'O', 'mobile' => '9812345670', 'email' => 'desk@example.com', 'city' => 'Pune', 'status' => 'approved', 'subdomain' => 'deskshop', 'setup_done_at' => now()]);
    }

    private function staff(string $type = 'support'): SupportStaff
    {
        return SupportStaff::create(['name' => ucfirst($type), 'email' => "$type@ambons.test", 'type' => $type]);
    }

    public function test_a_closed_chat_leaves_the_store_and_only_the_admin_deletes_it(): void
    {
        $s = $this->store();
        foreach (['one', 'two', 'three', 'four'] as $m) $this->withSession(['store_id' => $s->id])->postJson('/store/help', ['message' => $m])->assertOk();
        $t = HelpTicket::sole();
        $this->assertSame(4, $t->messages()->count());
        $desk = ['staff_id' => $this->staff()->id];
        $this->flushSession();
        $this->withSession($desk)->postJson("/api/support/help/tickets/{$t->id}/flag", ['flag' => 'unsolved'])->assertOk();
        $this->withSession($desk)->postJson("/api/support/help/tickets/{$t->id}/close")->assertOk()->assertJsonPath('me.admin', false)->assertJsonPath('me.terminal', false);
        $this->withSession($desk)->deleteJson("/api/admin/help/tickets/{$t->id}")->assertUnauthorized();
        $this->withSession($desk)->getJson('/api/admin/stores-list')->assertUnauthorized();
        $this->flushSession();
        $this->withSession(['store_id' => $s->id])->getJson('/store/help')->assertOk()->assertJsonPath('ticket', null);
        $this->flushSession();
        $this->withSession(['ambons_admin_logged_in' => true])->deleteJson("/api/admin/help/tickets/{$t->id}")->assertOk();
        $this->assertSame(0, HelpTicket::count());
    }

    public function test_support_enters_a_store_only_with_consent_and_only_technical_runs_commands(): void
    {
        $s = $this->store();
        $plain = ['staff_id' => $this->staff()->id];
        $tech = ['staff_id' => $this->staff('technical')->id];
        $this->withSession($plain)->postJson("/api/support/help/stores/{$s->id}/open")->assertForbidden();
        $this->withSession($tech)->postJson("/api/support/help/stores/{$s->id}/run", ['command' => 'status'])->assertForbidden();   // no consent yet
        $this->flushSession();
        $this->withSession(['ambons_admin_logged_in' => true])->postJson("/api/admin/help/stores/{$s->id}/run", ['command' => 'status'])->assertForbidden();   // the admin asks too
        $this->flushSession();
        $owner = ['store_id' => $s->id];
        $this->withSession($owner)->postJson('/store/help', ['message' => 'Help'])->assertOk();
        $t = HelpTicket::sole();
        $this->withSession($owner)->postJson('/store/help/permission', ['answer' => 'allow'])->assertStatus(422);   // nobody asked
        $this->flushSession();
        $this->withSession($plain)->postJson("/api/support/help/tickets/{$t->id}/ask")->assertOk();
        $this->withSession($plain)->postJson("/api/support/help/tickets/{$t->id}/ask")->assertStatus(422);
        $this->flushSession();
        $this->withSession($owner)->getJson('/store/help')->assertJsonPath('ticket.asked', true)->assertJsonPath('ticket.allowed_until', null);
        $this->withSession($owner)->postJson('/store/help/permission', ['answer' => 'allow'])->assertOk()->assertJsonPath('ticket.asked', false);
        $this->flushSession();
        $this->withSession($plain)->postJson("/api/support/help/stores/{$s->id}/run", ['command' => 'status'])->assertForbidden();
        foreach (array_keys(Support::COMMANDS) as $c) $this->withSession($tech)->postJson("/api/support/help/stores/{$s->id}/run", ['command' => $c])->assertOk();
        $this->withSession($tech)->postJson("/api/support/help/stores/{$s->id}/run", ['command' => 'rm -rf'])->assertStatus(422);
        $this->withSession($plain)->postJson("/api/support/help/stores/{$s->id}/open")->assertOk();
        $this->get('/store/dashboard')->assertOk()->assertSee('Support session');
        $this->post('/store/admin-address', ['admin_slug' => 'mine'])->assertForbidden();
        $this->postJson('/store/help/permission', ['answer' => 'stop'])->assertForbidden();   // only the owner answers
        $this->flushSession();
        $this->withSession($plain)->postJson("/api/support/help/tickets/{$t->id}/close")->assertOk();
        $this->assertNull(Support::allowedUntil($s));   // closing the chat ends it
        $this->flushSession();
        $this->withSession($plain + ['store_id' => $s->id, 'support_store' => $s->id])->get('/store/dashboard')->assertRedirect(route('partner.login'));
    }

    public function test_the_store_sees_commands_only_when_the_admin_turns_them_on(): void
    {
        $s = $this->store();
        $this->withSession(['store_id' => $s->id])->post('/store/support/run', ['command' => 'status'])->assertForbidden();
        $s->forceFill(['terminal_on' => true])->save();
        $this->withSession(['store_id' => $s->id])->post('/store/support/run', ['command' => 'status'])->assertSessionHas('output');
    }

    public function test_admin_adds_edits_and_deletes_a_store(): void
    {
        $admin = $this->withSession(['ambons_admin_logged_in' => true]);
        $admin->postJson('/api/admin/stores-list', ['store_name' => 'New Shop', 'mobile' => '9812345671', 'email' => 'new@shop.in'])->assertOk()->assertJsonPath('users.0.product', 'Medical store');
        $s = Store::where('email', 'new@shop.in')->sole();
        $admin->putJson("/api/admin/stores-list/{$s->id}", ['store_name' => 'Renamed', 'mobile' => '9812345671', 'email' => 'new@shop.in'])->assertOk();
        $admin->deleteJson("/api/admin/stores-list/{$s->id}", ['confirm' => 'wrong'])->assertStatus(422);
        $admin->deleteJson("/api/admin/stores-list/{$s->id}", ['confirm' => $s->code])->assertOk();
        $this->assertNull(Store::find($s->id));
    }

    public function test_first_time_setup_can_be_skipped(): void
    {
        $s = $this->store();
        $s->update(['setup_done_at' => null]);
        $this->withSession(['store_id' => $s->id])->get('/store/dashboard')->assertRedirect(route('store.setup'));
        $this->withSession(['store_id' => $s->id])->get('/store/setup')->assertOk()->assertSee('First Time Setup')->assertSee('Skip');
        $this->withSession(['store_id' => $s->id])->get('/store/dashboard?skip=1')->assertOk();
    }

    public function test_the_bot_answers_until_a_person_has_replied(): void
    {
        \App\Models\MarketingSetting::setVal('openai_api_key', 'test-key', true, 'openai');
        \App\Models\MarketingSetting::setVal('helpbot_enabled', '1', true, 'helpbot');
        \App\Models\MarketingSetting::setVal('helpbot_training', 'Bills are under Bills.', true, 'helpbot');
        \Illuminate\Support\Facades\Http::fake(['api.openai.com/*' => \Illuminate\Support\Facades\Http::response(['choices' => [['message' => ['content' => 'Open Bills.']]]])]);
        $s = $this->store();
        $this->withSession(['store_id' => $s->id])->postJson('/store/help', ['message' => 'Where are bills?'])->assertOk()->assertJsonPath('ticket.messages.1.from', 'bot');
        HelpTicket::sole()->update(['replied_at' => now()]);
        $this->withSession(['store_id' => $s->id])->postJson('/store/help', ['message' => 'Thanks'])->assertOk()->assertJsonCount(3, 'ticket.messages');
    }

    public function test_the_desk_page_shows_login_or_the_desk(): void
    {
        $this->get('/support')->assertOk()->assertSee('Send code')->assertDontSee('Help chats');
        $this->withSession(['staff_id' => $this->staff()->id])->get('/support')->assertOk()->assertSee('Help chats')->assertDontSee('Support staff');
    }
}
