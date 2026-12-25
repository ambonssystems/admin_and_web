<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CloudinaryUploadTest extends TestCase
{
    use RefreshDatabase;

    private function cloud(): void
    {
        \App\Services\Media::save(['cloud' => 'demo-cloud', 'key' => 'test-key', 'secret' => 'test-secret', 'folder' => 'ambons']);
        Http::fake(['api.cloudinary.com/*' => fn ($r) => Http::response(['secure_url' => 'https://res.cloudinary.com/demo-cloud/image/upload/v1/x.png'])]);
    }

    private function admin(): void
    {
        $a = AdminUser::factory()->create(['password' => Hash::make('Pw-test-12345')]);
        $this->postJson('/api/admin/login', ['email' => $a->email, 'password' => 'Pw-test-12345'])->assertOk();
    }

    private function img(string $n = 'a.png'): UploadedFile
    {
        return UploadedFile::fake()->image($n, 120, 120);
    }

    private function sent(): int
    {
        return Http::recorded()->filter(fn ($p) => str_contains($p[0]->url(), 'api.cloudinary.com/v1_1/demo-cloud/'))->count();
    }

    public function test_public_assets_go_to_cloudinary(): void
    {
        $this->cloud();
        $this->admin();
        $cdn = 'https://res.cloudinary.com/demo-cloud/image/upload/f_auto,q_auto/v1/x.png';

        $this->post('/api/admin/media', ['type' => 'favicon', 'file' => $this->img('f.png')], ['Accept' => 'application/json'])->assertOk();
        $this->post('/api/admin/marketing/blogs/upload-image', ['image' => $this->img()], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('url', $cdn);
        $this->post('/api/admin/marketing/email/upload-logo', ['logo' => $this->img()], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('url', $cdn);
        $this->post('/api/admin/marketing/brands', ['name' => 'Acme', 'logo' => $this->img()], ['Accept' => 'application/json'])->assertSuccessful();
        $this->post('/api/admin/partners/mail-template/logo', ['logo' => $this->img()], ['Accept' => 'application/json'])->assertOk();
        $this->post('/api/admin/plan-payment', ['upi' => 'shop@okicici', 'qr' => $this->img()], ['Accept' => 'application/json'])->assertOk();

        $this->assertSame(6, $this->sent());
        $this->assertSame('https://res.cloudinary.com/demo-cloud/image/upload/v1/x.png', \App\Models\SiteContent::first()->brand['favicon_url']);   // favicon: no format change
        $this->assertSame($cdn, \App\Models\BrandLogo::first()->logo_path);
        $this->assertSame($cdn, \App\Models\MarketingSetting::getVal('pay_qr', ''));
    }

    public function test_people_photos_and_ids_never_go_to_cloudinary(): void
    {
        $this->cloud();
        $this->admin();

        $this->post('/api/admin/profile/avatar', ['avatar' => $this->img()], ['Accept' => 'application/json'])->assertOk();
        $this->post('/api/admin/marketing/reviews', ['client_name' => 'Ravi', 'business_name' => 'X', 'industry' => 'Pharma', 'rating' => 5, 'review_text' => 'Good', 'avatar' => $this->img()], ['Accept' => 'application/json'])->assertSuccessful();

        $this->assertSame(0, $this->sent());
        $this->assertStringStartsWith('/media/person/admin/', AdminUser::first()->avatar_path);
        $this->assertStringStartsWith('/media/person/review/', \App\Models\Review::first()->avatar_path);
    }

    public function test_store_setup_logo_goes_to_cloudinary_but_pharmacist_photo_stays_here(): void
    {
        $this->cloud();
        $s = Store::create(['store_name' => 'S', 'owner_name' => 'O', 'mobile' => '9876500001', 'email' => 'o@example.com', 'city' => 'Pune', 'status' => 'pending']);
        $this->withSession(['store_id' => $s->id])->post('/store/setup', [
            'store_type' => 'retail', 'state' => 'Maharashtra', 'city' => 'Pune', 'store_name' => 'S', 'drug_licence_no' => 'MH-12345', 'licence_holder' => 'O', 'licence_address' => 'Addr', 'licence_valid_upto' => now()->addYear()->format('d/m/Y'),
            'store_address' => 'Shop 4, MG Road, Camp, Pune', 'pincode' => '411001', 'pharmacist_name' => 'P', 'pharmacist_reg_no' => 'R123',
            'pharmacist_photo' => $this->img('p.png'), 'logo' => \Illuminate\Http\UploadedFile::fake()->image('l.png', 600, 200), 'store_photo' => $this->img('s.png'),
        ], ['Accept' => 'application/json'])->assertOk();

        $s->refresh();
        $this->assertSame(2, $this->sent());   // logo + storefront
        $this->assertStringStartsWith('https://res.cloudinary.com/', $s->logo);
        $this->assertStringStartsWith('https://res.cloudinary.com/', $s->store_photo);
        $this->assertStringStartsWith('/media/person/pharmacist/', $s->pharmacist_photo);
    }

    public function test_without_keys_everything_stays_local_and_cloudinary_failure_falls_back(): void
    {
        $this->admin();
        Http::fake();
        $r = $this->post('/api/admin/marketing/blogs/upload-image', ['image' => $this->img()], ['Accept' => 'application/json'])->assertOk();
        $this->assertStringStartsWith('/uploads/blogs/', $r->json('url'));
        Http::assertNothingSent();

        \App\Services\Media::save(['cloud' => 'demo-cloud', 'key' => 'k', 'secret' => 's', 'folder' => 'ambons']);
        Http::fake(['api.cloudinary.com/*' => Http::response(['error' => ['message' => 'bad']], 401)]);
        $r = $this->post('/api/admin/marketing/blogs/upload-image', ['image' => $this->img()], ['Accept' => 'application/json'])->assertOk();
        $this->assertStringStartsWith('/uploads/blogs/', $r->json('url'));
    }

    public function test_upload_is_signed_and_secret_is_not_sent(): void
    {
        $this->cloud();
        $this->admin();
        $this->post('/api/admin/marketing/blogs/upload-image', ['image' => $this->img()], ['Accept' => 'application/json'])->assertOk();
        Http::assertSent(function ($req) {
            $b = $req->body();

            return str_contains($b, 'name="api_key"') && str_contains($b, 'name="signature"') && !str_contains($b, 'test-secret');
        });
    }

    public function test_settings_secret_is_encrypted_and_masked_and_connection_test_works(): void
    {
        $this->admin();
        $this->putJson('/api/admin/cloudinary', ['cloud' => 'demo-cloud', 'key' => '123456', 'secret' => 'abcdSECRET9876', 'folder' => 'ambons'])
            ->assertOk()->assertJsonPath('secret_set', true)->assertJsonPath('secret_mask', str_repeat('•', 12) . '9876')->assertJsonMissingPath('secret');
        $raw = \App\Models\MarketingSetting::where('key', 'cld_secret')->value('value');
        $this->assertStringNotContainsString('abcdSECRET9876', $raw);

        $this->putJson('/api/admin/cloudinary', ['cloud' => 'demo-cloud', 'key' => '123456', 'secret' => '', 'folder' => 'ambons'])->assertOk();   // blank keeps it
        $this->assertSame('abcdSECRET9876', \App\Services\Media::settings()['secret']);

        Http::fake(['api.cloudinary.com/v1_1/demo-cloud/ping' => Http::sequence()->push(['status' => 'ok'])->push(['error' => ['message' => 'Invalid api_key']], 401)]);
        $this->postJson('/api/admin/cloudinary/test', [])->assertOk()->assertJsonPath('ok', true);
        $this->postJson('/api/admin/cloudinary/test', [])->assertOk()->assertJsonPath('ok', false)->assertJsonPath('message', 'Invalid api_key');
        $this->getJson('/api/admin/cloudinary')->assertOk()->assertJsonMissingPath('secret');
    }

    public function test_cloudinary_settings_need_admin_login(): void
    {
        $this->getJson('/api/admin/cloudinary')->assertStatus(401);
        $this->postJson('/api/admin/cloudinary/test', [])->assertStatus(401);
    }

    public function test_uploads_are_original_and_display_urls_are_adaptive(): void
    {
        $this->cloud();
        $this->admin();
        $this->post('/api/admin/marketing/blogs/upload-image', ['image' => $this->img()], ['Accept' => 'application/json'])->assertOk();
        Http::assertSent(fn ($r) => !preg_match('/name="(transformation|eager|width|height|quality|crop)"/', $r->body()));

        $u = 'https://res.cloudinary.com/demo-cloud/image/upload/f_auto,q_auto/v1/x.png';
        $set = \App\Services\Media::srcset($u, 40);
        $this->assertStringContainsString('f_auto,q_auto,c_limit,h_80/v1/x.png 2x', $set);
        $this->assertStringContainsString('h_120/v1/x.png 3x', $set);
        $this->assertSame('', \App\Services\Media::srcset('/uploads/brand/logo.png', 40));
        $this->assertSame('https://res.cloudinary.com/demo-cloud/image/upload/v1/x.png', \App\Services\Media::plain($u));
    }

    public function test_admin_page_has_the_cloudinary_card(): void
    {
        $this->admin();
        $this->get('/admin')->assertOk()->assertSee('id="cldCard"', false)->assertSee('Test connection')->assertSee('API secret');
    }
}
