<?php

namespace Tests\Feature;

use App\Models\Download;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_count_switch_and_merge(): void
    {
        Storage::fake('local');
        $api = '/api/admin/marketing/downloads';
        $this->getJson($api)->assertStatus(401);
        $this->withSession(['ambons_admin_logged_in' => true]);
        $this->post($api, ['title' => 'Shop theme', 'zip' => UploadedFile::fake()->create('shop.zip', 5, 'application/zip')])->assertOk();
        $d = Download::sole();
        $this->get("/downloads/{$d->id}")->assertOk()->assertDownload('shop.zip');
        $this->assertSame(1, $d->fresh()->downloads);

        $this->putJson("$api/{$d->id}", ['fake_downloads' => 500])->assertOk();
        $this->postJson("$api/{$d->id}/merge")->assertStatus(422);
        $this->get('/')->assertOk()->assertSee('1 download')->assertDontSee('500 downloads');
        $this->putJson("$api/{$d->id}", ['fake_downloads' => 1])->assertOk();
        $this->postJson("$api/{$d->id}/merge")->assertOk();
        $this->assertSame([1, 0], [$d->fresh()->downloads, $d->fresh()->fake_downloads]);

        $this->putJson("$api/{$d->id}", ['price' => 99])->assertOk();
        $this->get("/downloads/{$d->id}")->assertNotFound();
        $this->putJson("$api/{$d->id}", ['price' => 0, 'is_enabled' => false])->assertOk();
        $this->get("/downloads/{$d->id}")->assertNotFound();
    }
}
