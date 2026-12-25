<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Services\StoreSiteData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreSiteTimingsTest extends TestCase
{
    use RefreshDatabase;

    private const PAGE = '<html><head></head><body><a href="#stock">Stock</a><div class="art"></div><script id="store-data" type="application/json">{}</script></body></html>';

    public function test_board_and_timings_follow_the_owners_hours(): void
    {
        $s = Store::create(['store_name' => 'Timed Store', 'owner_name' => 'T', 'mobile' => '9999900022', 'email' => 'timed@ambons.test', 'city' => 'Lucknow']);
        $html = StoreSiteData::apply(self::PAGE, $s->fresh());
        $this->assertStringNotContainsString('<div class="oboard"', $html);

        $s->update(['opens_at' => '09:00', 'closes_at' => '22:30', 'closed_day' => 0]);
        $html = StoreSiteData::apply(self::PAGE, $s->fresh());
        $this->assertStringContainsString('<div class="oboard"', $html);
        $this->assertStringContainsString('{"from":"09:00","to":"22:30","off":0}', $html);
        $this->assertStringContainsString('"timings":"9:00 AM to 10:30 PM. Closed on Sunday."', $html);
    }
}
