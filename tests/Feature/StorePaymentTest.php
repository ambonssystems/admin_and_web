<?php

namespace Tests\Feature;

use App\Models\DemoProduct;
use App\Models\DemoTheme;
use App\Models\MarketingSetting;
use App\Models\Plan;
use App\Models\Store;
use App\Models\StorePayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorePaymentTest extends TestCase
{
    use RefreshDatabase;

    private function store(string $mobile, array $extra = []): Store
    {
        return Store::create($extra + ['store_name' => 'S' . $mobile, 'owner_name' => 'O', 'mobile' => $mobile, 'email' => $mobile . '@example.com', 'city' => 'Pune', 'status' => 'approved',
            'site_status' => 'none', 'subdomain' => 's' . $mobile, 'setup_done_at' => now()]);
    }

    private function pay(Store $s, array $data)
    {
        return $this->withSession(['store_id' => $s->id])->post('/store/pay', $data);
    }

    public function test_a_theme_unlocks_only_after_the_admin_approves_the_utr(): void
    {
        MarketingSetting::setVal('pay_upi_id', 'ambons@upi');
        $product = DemoProduct::firstOrCreate(['slug' => 'medical-store'], ['name' => 'Medical store']);
        $t = DemoTheme::create(['demo_product_id' => $product->id, 'slug' => 'zz-pay', 'name' => 'ZZ Pay', 'source' => 'upload', 'folder' => 'zz-pay', 'preview_url' => '/x', 'price' => 499, 'position' => 9]);
        $s = $this->store('9765400031');
        $other = $this->store('9765400032');
        $as = fn () => $this->withSession(['store_id' => $s->id]);
        $as()->get('/store/themes')->assertOk()->assertSee('am=499.00', false)->assertSee('tn=AMBT' . $s->id . '-' . $t->id, false);

        // only a 12 digit UTR and a real picture are accepted; no session, no payment
        $this->flushSession();
        $this->post('/store/pay', ['kind' => 'theme', 'item_id' => $t->id, 'utr' => '123456789012'])->assertForbidden();
        foreach (['12345', '12345678901a', '<script>12345'] as $bad) $this->pay($s, ['kind' => 'theme', 'item_id' => $t->id, 'utr' => $bad])->assertSessionHasErrors('utr');
        $this->pay($s, ['kind' => 'theme', 'item_id' => $t->id, 'utr' => '123456789012', 'screenshot' => UploadedFile::fake()->create('x.svg', 5, 'image/svg+xml')])->assertSessionHasErrors('screenshot');
        $this->assertSame(0, StorePayment::count());

        // the amount is ours, whatever the form says
        Storage::fake('local');
        $this->pay($s, ['kind' => 'theme', 'item_id' => $t->id, 'utr' => '123456789012', 'amount' => 1, 'status' => 'approved', 'screenshot' => UploadedFile::fake()->image('p.png')])->assertSessionHas('notice');
        $p = StorePayment::first();
        $this->assertSame(['pending', 499.0], [$p->status, (float) $p->amount]);
        Storage::disk('local')->assertExists($p->screenshot);
        $as()->post('/store/themes', ['theme_id' => $t->id])->assertSessionHas('error');
        $this->pay($s, ['kind' => 'theme', 'item_id' => $t->id, 'utr' => '999999999999'])->assertSessionHas('error');
        $this->pay($other, ['kind' => 'theme', 'item_id' => $t->id, 'utr' => '123456789012'])->assertSessionHas('error');
        $this->assertSame(1, StorePayment::count());

        // only an admin decides
        $this->flushSession();
        $this->postJson("/api/admin/plan-payments/{$p->id}/approve")->assertUnauthorized();
        $this->getJson("/api/admin/plan-payments/{$p->id}/screenshot")->assertUnauthorized();
                $this->withSession(['ambons_admin_logged_in' => true]);
        $this->get("/api/admin/plan-payments/{$p->id}/screenshot")->assertOk();
        $this->postJson("/api/admin/plan-payments/{$p->id}/reject", ['note' => '<b>x'])->assertStatus(422);
        $this->postJson("/api/admin/plan-payments/{$p->id}/reject", ['note' => 'Not in our bank'])->assertOk()->assertJsonPath('payments.0.status', 'rejected');
        $this->postJson("/api/admin/plan-payments/{$p->id}/approve")->assertStatus(422);
        $this->flushSession();
        $as()->post('/store/themes', ['theme_id' => $t->id])->assertSessionHas('error');

        $this->pay($s, ['kind' => 'theme', 'item_id' => $t->id, 'utr' => '123456789012'])->assertSessionHas('notice');
        $this->flushSession();
        $this->withSession(['ambons_admin_logged_in' => true])->postJson("/api/admin/plan-payments/{$p->id}/approve")->assertOk();
        $this->flushSession();
        $as()->post('/store/themes', ['theme_id' => $t->id])->assertSessionHas('notice');
        $this->assertSame($t->id, (int) $s->fresh()->theme_id);
        $this->pay($s, ['kind' => 'theme', 'item_id' => $t->id, 'utr' => '555555555555'])->assertSessionHas('error');
    }

    public function test_an_approved_plan_payment_moves_the_store_to_the_licence_check(): void
    {
        MarketingSetting::setVal('pay_upi_id', 'ambons@upi');
        $plan = Plan::where('name', 'Basic')->first();
        $plan->update(['price' => 1000, 'setup_fee' => 250]);
        $s = $this->store('9765400033', ['site_status' => 'payment_pending', 'selected_plan_id' => $plan->id, 'payment_ref' => 'AMBTEST123']);
        $this->withSession(['store_id' => $s->id])->get('/store/dashboard')->assertOk()->assertSee('am=1250.00', false)->assertSee('UTR number');

        $this->pay($s, ['kind' => 'plan', 'item_id' => $plan->id, 'utr' => '222222222222'])->assertSessionHas('notice');
        $p = StorePayment::first();
        $this->assertSame([1250.0, 'AMBTEST123'], [(float) $p->amount, $p->ref]);
        $this->assertSame('payment_pending', $s->fresh()->site_status);
        $this->withSession(['store_id' => $s->id])->get('/store/dashboard')->assertSee('Verification pending');

        $this->flushSession();
                $this->withSession(['ambons_admin_logged_in' => true])->postJson("/api/admin/plan-payments/{$p->id}/approve")->assertOk();
        $this->assertSame('fsda_review', $s->fresh()->site_status);
    }
}
