<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Store;
use App\Models\StoreBill;
use App\Models\StoreProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorePosTest extends TestCase
{
    use RefreshDatabase;

    private function store(string $mobile = '9765400020'): Store
    {
        return Store::create(['store_name' => 'S', 'owner_name' => 'O', 'mobile' => $mobile, 'email' => $mobile . '@example.com', 'city' => 'Lucknow', 'status' => 'approved',
            'site_status' => 'live', 'plan_id' => Plan::where('name', 'Platinum')->value('id'), 'plan_ends_at' => now()->addMonth(), 'setup_done_at' => now()]);
    }

    private function med(Store $s, array $more = []): StoreProduct
    {
        return StoreProduct::create($more + ['store_id' => $s->id, 'category' => 'Fever & pain', 'name' => 'Dolo 650', 'mrp' => 100, 'qty' => 12, 'gst_rate' => 5]);
    }

    private function as(Store $s): static
    {
        return $this->withSession(['store_id' => $s->id]);
    }

    public function test_a_bill_takes_stock_and_works_out_the_total_on_the_server(): void
    {
        $s = $this->store();
        $p = $this->med($s);
        $this->as($s)->post('/store/billing', ['lines' => [$p->id => 3], 'pay' => 'Cash', 'discount' => 10, 'total' => 1])->assertSessionHasNoErrors()->assertRedirect();
        $b = StoreBill::sole();
        $this->assertSame([270.0, 1, 12.86], [$b->total, $b->seq, $b->lines[0]['tax']]);
        $this->assertSame([9, 1], [$p->fresh()->qty, $p->fresh()->status]);
        $this->as($s)->get('/store/billing')->assertOk()->assertSee('posData');
        $this->as($s)->get('/store/bills')->assertOk()->assertSee($b->number());
        $this->as($s)->get("/store/bills/{$b->id}")->assertOk()->assertSee('270.00');
        $this->as($s)->get('/store/alerts')->assertOk()->assertSee('Dolo 650');
        $this->as($s)->get('/store/dashboard')->assertOk()->assertSee('Sales today')->assertSee('₹270');
        $this->as($s)->get('/store/app')->assertOk();
    }

    public function test_billing_refuses_more_than_stock_expired_medicines_unchecked_prescriptions_and_scripts(): void
    {
        $s = $this->store();
        $p = $this->med($s);
        $old = $this->med($s, ['name' => 'Old', 'expiry' => now()->subMonths(2)->endOfMonth()]);
        $rx = $this->med($s, ['name' => 'Rx one', 'rx' => true]);
        foreach ([[$p->id => 13], [$old->id => 1], [$rx->id => 1], [999999 => 1]] as $lines) {
            $this->as($s)->post('/store/billing', ['lines' => $lines, 'pay' => 'Cash'])->assertSessionHasErrors('lines');
        }
        $this->as($s)->post('/store/billing', ['lines' => [$p->id => 1], 'pay' => 'Cash', 'customer' => '<script>'])->assertSessionHasErrors('customer');
        $this->assertSame(0, StoreBill::count());
        $this->assertSame(12, $p->fresh()->qty);
    }

    public function test_another_store_cannot_bill_read_or_count_this_stores_things(): void
    {
        $a = $this->store();
        $b = $this->store('9765400021');
        $p = $this->med($a);
        $this->as($a)->post('/store/billing', ['lines' => [$p->id => 1], 'pay' => 'UPI']);
        $this->as($b)->post('/store/billing', ['lines' => [$p->id => 1], 'pay' => 'UPI'])->assertSessionHasErrors('lines');
        $this->as($b)->get('/store/bills/' . StoreBill::value('id'))->assertNotFound();
        $this->as($b)->post("/store/stock/{$p->id}/quantity", ['delta' => 10])->assertNotFound();
        $this->as($b)->postJson('/store/stock/import', ['rows' => [['name' => 'Dolo 650', 'mrp' => 1, 'qty' => 500]]])->assertOk();
        $this->assertSame(11, $p->fresh()->qty);
        $this->flushSession()->get('/store/billing')->assertRedirect();
        $this->post('/store/billing', ['lines' => [$p->id => 1], 'pay' => 'UPI'])->assertForbidden();
    }

    public function test_low_and_too_much_stock_raise_alerts_and_clear_again(): void
    {
        $s = $this->store();
        $p = $this->med($s, ['qty' => 50, 'low_at' => 10, 'high_at' => 40]);
        $this->as($s)->get('/store/alerts?tab=high')->assertOk()->assertSee('Dolo 650');
        $this->as($s)->get('/store/alerts?tab=low')->assertDontSee('Dolo 650');
        $this->as($s)->post("/store/stock/{$p->id}/quantity", ['set' => 10]);
        $this->as($s)->get('/store/alerts?tab=low')->assertSee('Dolo 650');
        $this->as($s)->get('/store/alerts?tab=high')->assertDontSee('Dolo 650');
        $this->as($s)->post("/store/stock/{$p->id}/quantity", ['set' => 25]);
        $this->assertSame(0, StoreProduct::alerting()->count());
    }

    public function test_every_plan_sees_every_theme_locked(): void
    {
        $s = $this->store();
        $s->update(['plan_id' => Plan::where('name', 'Enterprise')->value('id')]);
        $product = \App\Models\DemoProduct::where('slug', 'medical-store')->firstOrFail();
        $make = fn (string $name, int $price) => \App\Models\DemoTheme::create(['demo_product_id' => $product->id, 'name' => $name, 'slug' => strtolower($name), 'folder' => strtolower($name),
            'preview_url' => '/demo-themes/x/', 'source' => 'upload', 'is_enabled' => true, 'price' => $price, 'position' => 1, 'palette' => []]);
        $free = $make('Bento', 0);
        $paid = $make('Apotheca', 499);
        $this->as($s)->get('/store/themes')->assertOk()->assertSee('Bento')->assertSee('Apotheca')->assertSee('Buy and unlock');
        $this->as($s)->post('/store/themes', ['theme_id' => $paid->id])->assertSessionHas('error');
        $this->assertNull($s->fresh()->theme_id);
        $this->as($s)->post('/store/themes', ['theme_id' => $free->id])->assertSessionHas('error');
        $this->assertNull($s->fresh()->theme_id);   // locked on every plan until it is bought
        $this->as($s)->get('/store/themes')->assertSee('This theme is applied');   // the Ambons design
    }

    public function test_the_site_shows_each_certificate_qr_and_a_verified_tick_and_a_letter_icon_until_one_is_uploaded(): void
    {
        $s = $this->store();
        \Illuminate\Support\Facades\Storage::fake('local');
        \Illuminate\Support\Facades\Storage::disk('local')->put('licences/1/a.webp', 'x');
        $s->update(['pharmacist_name' => 'R Singh', 'pharmacist_valid_upto' => now()->addYear(), 'pharmacy_licence_doc' => 'licences/1/a.webp', 'logo' => '/uploads/logo.png']);
        $html = \App\Services\StoreSiteData::apply('<head></head><body></body>', $s->fresh());
        $this->assertStringContainsString('data-certqr="pharmacy"', $html);
        $this->assertStringContainsString('aria-label="Verified"', $html);
        $this->assertStringContainsString('<link rel="icon" href="data:image/svg+xml;base64,', $html);
        $s->update(['favicon' => '/uploads/icon.png']);
        $this->assertStringContainsString('<link rel="icon" href="/uploads/icon.png">', \App\Services\StoreSiteData::apply('<head></head><body></body>', $s->fresh()));
    }

    public function test_an_uploaded_theme_keeps_its_scripts_and_gets_the_licence_section_from_the_server(): void
    {
        $s = $this->store();
        $s->update(['drug_licence_no' => 'RLF20UP2030000001', 'drug_licence_no2' => 'RLF21UP2030000002']);
        $script = '<script>app.innerHTML = `<section id="licence"><b>x</b></section><section id="pharmacist">y</section></body>`;</script>';
        $html = \App\Services\StoreSiteData::theme('<html><head></head><body><div id="app"></div>' . $script . '</body></html>', $s->fresh());
        $this->assertStringContainsString($script, $html);
        $this->assertStringContainsString('"dl21b":"RLF21UP2030000002"', $html);
        $this->assertGreaterThan(strpos($html, $script), strpos($html, '>RLF21UP2030000002</td>'));
    }

    public function test_a_theme_gets_the_logo_and_a_shopfront_with_the_store_name(): void
    {
        $s = $this->store();
        $s->update(['logo' => '/uploads/logo.png', 'store_photo' => null]);
        $html = \App\Services\StoreSiteData::theme('<html><head></head><body><div id="app"></div></body></html>', $s->fresh());
        $this->assertStringContainsString('"photo":"data:image/svg+xml;base64,', $html);
        $this->assertStringContainsString('"logo":"/uploads/logo.png"', $html);
        preg_match('#"photo":"data:image/svg\+xml;base64,([^"]+)"#', $html, $m);
        $this->assertStringContainsString('>' . e($s->store_name) . '</text>', base64_decode($m[1]));
    }

    public function test_a_free_theme_opens_for_every_store(): void
    {
        $s = $this->store();
        $t = \App\Models\DemoTheme::create(['demo_product_id' => \App\Models\DemoProduct::firstOrCreate(['slug' => 'medical-store'], ['name' => 'Medical store'])->id,
            'slug' => 'free-one', 'name' => 'Free one', 'source' => 'upload', 'folder' => 'free-one', 'preview_url' => '/x/', 'is_enabled' => true]);
        $this->as($s)->post('/store/themes', ['theme_id' => $t->id])->assertSessionHas('error');
        $t->update(['is_free' => true]);
        $this->as($s)->post('/store/themes', ['theme_id' => $t->id])->assertSessionHas('notice');
        $this->assertSame($t->id, $s->fresh()->theme_id);
    }

    public function test_the_site_has_the_map_the_qr_download_and_the_chip_only_when_switched_on(): void
    {
        $s = $this->store();
        $this->med($s);
        $page = '<head></head><body><a class="btn" href="#visit" data-i="b2">Get directions</a><section id="qr"><ol class="steps"><li>x</li></ol></section><div class="visit"><div><h3>A</h3><p></p></div></div></body>';
        $html = \App\Services\StoreSiteData::apply($page, $s->fresh());
        $this->assertStringContainsString('class="vmap"', $html);
        $this->assertStringContainsString('data-lic="qr"', $html);
        $this->assertStringContainsString('id="licView"', $html);
        $this->assertStringNotContainsString('class="schip"', $html);
        $this->as($s)->post('/store/site-extras', ['site_chip' => 1, 'inspected_on' => '2026-01-05', 'inspected_by' => 'A Singh'])->assertSessionHas('notice');
        $html = \App\Services\StoreSiteData::apply($page, $s->fresh());
        $this->assertStringContainsString('1 added, 0 removed, 0 expired', $html);
        $this->assertStringContainsString('Last inspection 5 Jan 2026 by A Singh', $html);
        $this->as($s)->delete('/store/stock/' . \App\Models\StoreProduct::where('store_id', $s->id)->value('id'));
        $this->assertSame(1, (int) $s->fresh()->stock_removed);
    }

    public function test_the_owner_sees_who_verified_an_email_to_open_a_certificate(): void
    {
        $s = $this->store();
        \Illuminate\Support\Facades\DB::table('licence_views')->insert(['store_id' => $s->id, 'email' => 'visitor@example.com', 'what' => 'qr', 'created_at' => now(), 'updated_at' => now()]);
        $s->forceFill(['subdomain' => 's'])->save();
        $this->as($s)->get('/store/setup')->assertOk()->assertSee('visitor@example.com')->assertSee('QR download');
    }

    public function test_a_medicine_photo_is_optional_and_can_be_removed(): void
    {
        $s = $this->store();
        $base = ['name' => 'Dolo', 'category' => 'Fever', 'mrp' => 30];
        $this->as($s)->post('/store/stock', $base)->assertSessionHasNoErrors();
        $p = \App\Models\StoreProduct::where('store_id', $s->id)->sole();
        $this->assertNull($p->photo);
        $this->as($s)->post('/store/stock/' . $p->id, $base + ['photo' => \Illuminate\Http\UploadedFile::fake()->image('a.png', 60, 60)])->assertSessionHasNoErrors();
        $url = $p->fresh()->photo;
        $this->assertStringStartsWith('/uploads/medicines/m-', $url);
        $this->as($s)->post('/store/stock/' . $p->id, $base)->assertSessionHasNoErrors();
        $this->assertSame($url, $p->fresh()->photo);   // saving again keeps it
        $this->as($s)->post('/store/stock/' . $p->id, $base + ['remove_photo' => 1]);
        $this->assertNull($p->fresh()->photo);
        unlink(public_path($url));
    }

    public function test_quantity_buttons_and_import_update_the_stock(): void
    {
        $s = $this->store();
        $p = $this->med($s);
        $this->as($s)->post("/store/stock/{$p->id}/quantity", ['delta' => -1]);
        $this->assertSame(11, $p->fresh()->qty);
        $this->as($s)->post("/store/stock/{$p->id}/quantity", ['set' => 0]);
        $this->assertSame([0, 2], [$p->fresh()->qty, $p->fresh()->status]);

        $this->as($s)->postJson('/store/stock/import', ['rows' => [
            ['name' => 'Dolo 650', 'qty' => 40],
            ['name' => 'Pan 40', 'category' => 'Stomach', 'mrp' => 155, 'qty' => 25, 'expiry' => '2028-08', 'store_id' => 999],
            ['name' => '<b>x</b>', 'mrp' => 5],
        ]])->assertOk()->assertJsonFragment(['message' => 'Import done: 1 added, 1 updated, 1 skipped. Row 3: The name must be plain text: no < or > and no control characters.']);
    }

    public function test_an_rx_medicine_needs_the_doctors_name_and_the_name_is_remembered(): void
    {
        $s = \App\Models\Store::create(['store_name' => 'Rx Store', 'owner_name' => 'R', 'mobile' => '9999900044', 'email' => 'rx@ambons.test', 'city' => 'Lucknow']);
        $s->forceFill(['plan_id' => \App\Models\Plan::where('name', 'Enterprise')->value('id'), 'status' => 'approved', 'plan_ends_at' => now()->addMonth()])->save();
        $p = \App\Models\StoreProduct::create(['store_id' => $s->id, 'name' => 'Azee 500', 'category' => 'Antibiotic', 'mrp' => 100, 'qty' => 5, 'rx' => true]);
        $this->withSession(['store_id' => $s->id]);
        $this->post('/store/billing', ['lines' => [$p->id => 1], 'pay' => 'Cash'])->assertSessionHasErrors('lines');
        $this->post('/store/billing', ['lines' => [$p->id => 1], 'pay' => 'Cash', 'doctor' => 'Dr Khan'])->assertSessionHasNoErrors();
        $this->get('/store/billing')->assertOk()->assertSee('<option value="Dr Khan">', false);
        // managed in Edit store: a removed name stays removed although old bills carry it
        $this->post('/store/doctors', ['add' => 'Dr Rao'])->assertSessionHas('notice');
        $this->post('/store/doctors', ['remove' => 'Dr Khan'])->assertSessionHas('notice');
        $this->assertSame(['Dr Rao'], $s->fresh()->doctorList()->pluck('name')->all());
    }
}
