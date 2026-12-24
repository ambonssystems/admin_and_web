<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Store;
use App\Models\StoreProduct;
use App\Services\LicencePicture;
use App\Services\PartnerOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreProfileTest extends TestCase
{
    use RefreshDatabase;

    private function shop(): Store
    {
        return Store::create(['store_name' => 'Lic Shop', 'owner_name' => 'O', 'mobile' => '9765400030', 'email' => 'lic@example.com', 'city' => 'Pune', 'status' => 'approved',
            'site_status' => 'live', 'subdomain' => 'licshop', 'plan_id' => Plan::where('name', 'Platinum')->value('id'), 'plan_ends_at' => now()->addMonth(), 'setup_done_at' => now()]);
    }

    public function test_licence_picture_is_watermarked_and_only_loads_inside_the_page(): void
    {
        config(['app.base_domain' => 'ambons.test']);
        Storage::fake('local');
        $img = imagecreatetruecolor(400, 300);
        ob_start();
        imagepng($img);
        Storage::disk('local')->put('licences/1/a.png', $raw = ob_get_clean());
        $s = $this->shop();
        $s->update(['drug_licence_doc' => 'licences/1/a.png']);

        Storage::disk('local')->put('people/pharmacist/1.png', $raw);
        $s->update(['pharmacist_photo' => 'people/pharmacist/1.png']);
        $this->get('http://licshop.ambons.test/photo/pharmacist')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertNotSame($raw, LicencePicture::watermarked($s, 'drug'));
        [$ticket, $key] = LicencePicture::ticket($s, 'drug');
        $url = "http://licshop.ambons.test/licence/drug?t={$ticket}";
        $this->get('http://licshop.ambons.test/licence/drug')->assertNotFound();   // a copied link
        $this->get($url)->assertNotFound();                                        // without the page script
        $this->assertSame(2, \Illuminate\Support\Facades\DB::table('security_events')->where('kind', 'licence_download')->where('store_id', $s->id)->count());
        $sealed = $this->get($url, ['X-View' => '1'])->assertOk()->getContent();
        $this->assertFalse(@getimagesizefromstring($sealed));                      // scrambled on the wire
        $jpg = openssl_decrypt(substr($sealed, 12, -16), 'aes-256-gcm', base64_decode($key), OPENSSL_RAW_DATA, substr($sealed, 0, 12), substr($sealed, -16));
        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($jpg)[2]);
        $s->update(['drug_licence_no' => 'RLF20UP2030000001', 'licence_valid_upto' => now()->addYear()->toDateString(), 'pharmacist_name' => 'Asha Rao',
            'licence_history' => [['no' => 'RLF20UP2025000001', 'no2' => null, 'holder' => 'R', 'from' => '2020-01-01', 'upto' => '2025-01-01']]]);
        $site = \App\Services\StoreDisclosure::apply('<body><section id="licence">sample</section></body>', $s->fresh());
        $this->assertStringNotContainsString('sample', $site);
        $this->assertStringContainsString('data-lic="drug"', $site);
        $this->assertStringNotContainsString('/licence/drug?t=', $site);   // nothing to fetch before the email is verified
        $this->assertStringContainsString('>Valid</span>', $site);
        $this->assertStringContainsString('>Expired</span>', $site);
        $s->update(['drug_licence_no2' => 'RLF21UP2030000002']);
        $both = \App\Services\StoreDisclosure::apply('<body></body>', $s->fresh());
        $this->assertStringContainsString('>RLF21UP2030000002</td>', $both);   // one certificate, one row
        $this->assertStringContainsString('id="pharmacist"', $site);
    }

    public function test_stock_download_is_own_store_only_and_formula_safe(): void
    {
        $this->get('/store/stock/export')->assertForbidden();
        $s = $this->shop();
        StoreProduct::create(['store_id' => $s->id, 'name' => '=HYPERLINK(1)', 'category' => 'Tablets', 'mrp' => 10, 'status' => 0]);
        $csv = $this->withSession(['store_id' => $s->id])->get('/store/stock/export')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK(1)", $csv);
        $this->withSession(['store_id' => $s->id])->get('/store/stock/print')->assertOk()->assertSee('Lic Shop');
    }

    public function test_second_device_can_ask_for_a_code_but_the_account_has_a_cap(): void
    {
        $issue = fn () => PartnerOtp::issue('login', 'cap@example.com', 'store:1', '127.0.0.1');
        \Illuminate\Support\Facades\Mail::fake();
        $this->assertArrayHasKey('token', $issue());
        $this->assertArrayHasKey('error', $issue());            // same browser: wait
        for ($i = 0; $i < 4; $i++) {
            session()->flush();                                 // another device
            $this->assertArrayHasKey('token', $issue());
        }
        session()->flush();
        $this->assertSame(600, $issue()['retry_after']);
    }

    public function test_a_visitor_must_verify_an_email_to_get_the_picture(): void
    {
        config(['app.base_domain' => 'ambons.test']);
        Storage::fake('local');
        $img = imagecreatetruecolor(100, 100);
        ob_start();
        imagepng($img);
        Storage::disk('local')->put('licences/1/a.png', ob_get_clean());
        $s = $this->shop();
        $s->update(['drug_licence_doc' => 'licences/1/a.png', 'is_demo' => true]);
        \App\Models\MarketingSetting::setVal('otp_test_enabled', '1');
        \App\Models\MarketingSetting::setVal('otp_test_code', '123456');
        $u = 'http://licshop.ambons.test/licence/';
        $h = ['X-View' => '1'];

        $this->postJson($u . 'code', ['email' => 'viewer@gmail.com'])->assertNotFound();           // not from the page
        $this->postJson($u . 'code', ['email' => 'nope'], $h)->assertStatus(422);
        $token = $this->postJson($u . 'code', ['email' => 'viewer@gmail.com'], $h)->assertOk()->json('token');
        $this->postJson($u . 'verify', ['token' => $token, 'code' => '000000'], $h)->assertStatus(422);
        $item = $this->postJson($u . 'verify', ['token' => $token, 'code' => '123456'], $h)->assertOk()->json('items.drug');
        $this->get('http://licshop.ambons.test' . $item['url'], $h)->assertOk();
        $this->postJson($u . 'verify', ['token' => $token, 'code' => '123456'], $h)->assertStatus(422);   // one use
    }

    public function test_owner_manages_extra_licences_and_pharmacists(): void
    {
        config(['app.base_domain' => 'ambons.test']);
        Storage::fake('local');
        $this->post('/store/licences')->assertForbidden();
        $s = $this->shop();
        $s->update(['pharmacist_name' => 'Asha Rao']);
        $as = fn () => $this->withSession(['store_id' => $s->id]);

        $as()->post('/store/licences', ['no' => '<b>', 'form' => '20', 'holder' => 'R', 'upto' => '01/01/2030'])->assertSessionHas('error');
        $as()->post('/store/licences', ['no' => 'RLF21UP2020000001', 'form' => '21', 'holder' => 'R Singh', 'upto' => '01/01/2024'])->assertSessionHas('notice');
        $as()->post('/store/pharmacists', ['name' => 'Ravi Verma', 'reg_no' => '123456', 'photo' => \Illuminate\Http\UploadedFile::fake()->image('p.jpg')])->assertSessionHas('notice');
        $s->refresh();
        $this->assertSame(['RLF21UP2020000001', '2024-01-01'], [$s->licence_history[0]['no2'], $s->licence_history[0]['upto']]);
        $id = $s->more_pharmacists[0]['id'];

        $site = \App\Services\StoreDisclosure::apply('<body></body>', $s);
        $this->assertStringContainsString('/photo/pharmacist?p=' . $id, $site);
        $this->assertStringContainsString('scroll-snap-type', $site);        // two pharmacists: a row under the licence
        $this->get("http://licshop.ambons.test/photo/pharmacist?p={$id}")->assertOk();
        $as()->get('http://localhost/store/setup')->assertOk()->assertSee('addPharmacistModal')->assertSee('RLF21UP2020000001')->assertSee('Ravi Verma');

        $as()->put('http://localhost/store/licences/0', ['no' => 'RLF21UP2020000002', 'form' => '21', 'holder' => 'R Singh', 'upto' => '01/01/2031'])->assertSessionHas('notice');
        $this->assertSame('RLF21UP2020000002', $s->fresh()->licence_history[0]['no2']);
        $as()->put("http://localhost/store/pharmacists/{$id}", ['name' => 'Ravi K Verma', 'reg_no' => '123456'])->assertSessionHas('notice');
        $this->assertSame(['Ravi K Verma', $s->more_pharmacists[0]['photo']], [$s->fresh()->more_pharmacists[0]['name'], $s->fresh()->more_pharmacists[0]['photo']]);
        $as()->put('http://localhost/store/licences/9')->assertNotFound();
        $as()->delete('http://localhost/store/licences/0')->assertSessionHas('notice');
        $as()->delete("http://localhost/store/pharmacists/{$id}")->assertSessionHas('notice');
        $this->assertSame([], $s->fresh()->more_pharmacists);
    }
}
