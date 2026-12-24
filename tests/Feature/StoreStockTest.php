<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Store;
use App\Models\StoreProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreStockTest extends TestCase
{
    use RefreshDatabase;

    private array $med = ['category' => 'Fever & pain', 'name' => 'Dolo 650', 'mrp' => '33.50', 'status' => '0'];

    private function store(string $plan, string $mobile = '9765400010'): Store
    {
        return Store::create(['store_name' => 'S', 'owner_name' => 'O', 'mobile' => $mobile, 'email' => $mobile . '@example.com', 'city' => 'Lucknow', 'status' => 'approved',
            'site_status' => 'live', 'plan_id' => Plan::where('name', $plan)->value('id'), 'plan_ends_at' => now()->addMonth(), 'setup_done_at' => now()]);
    }

    private function as(Store $s): static
    {
        return $this->withSession(['store_id' => $s->id]);
    }

    public function test_a_store_adds_stock_within_its_plan_and_scripts_are_refused(): void
    {
        $s = $this->store('Basic');
        $this->get('/store/stock')->assertRedirect();
        $this->as($s)->get('/store/stock')->assertOk()->assertSee('Add a medicine');
        $this->as($s)->post('/store/stock', ['name' => '<script>x</script>'] + $this->med)->assertSessionHasErrors('name');
        $this->as($s)->post('/store/stock', $this->med)->assertSessionHasNoErrors();
        $this->assertSame(1, StoreProduct::where('store_id', $s->id)->count());

        $f = \App\Models\Feature::where('key', 'max_products')->value('id');
        \App\Models\PlanFeature::where('plan_id', $s->plan_id)->where('feature_id', $f)->update(['limit_value' => 1]);
        (new \ReflectionProperty(\App\Services\Entitlements::class, 'cache'))->setValue(null, []);
        $this->as($s)->post('/store/stock', ['name' => 'Crocin'] + $this->med)->assertSessionHasErrors('name');
    }

    public function test_one_store_cannot_touch_another_stores_medicine(): void
    {
        $a = $this->store('Basic');
        $b = $this->store('Basic', '9765400011');
        $p = StoreProduct::create(['store_id' => $a->id] + $this->med);
        $this->as($b)->post("/store/stock/{$p->id}", ['name' => 'Changed'] + $this->med)->assertNotFound();
        $this->as($b)->delete("/store/stock/{$p->id}")->assertNotFound();
        $this->assertSame('Dolo 650', $p->fresh()->name);
    }

    public function test_the_public_site_shows_the_stores_own_stock(): void
    {
        $s = $this->store('Basic');
        $html = '<head></head><script id="store-data" type="application/json">{"en":{},"stock":[{"brand":"Sample"}]}</script>';
        $this->assertStringContainsString('#stock,', \App\Services\StoreSiteData::apply($html, $s));
        StoreProduct::create(['store_id' => $s->id] + $this->med);
        $out = \App\Services\StoreSiteData::apply($html, $s);
        $this->assertStringContainsString('"brand":"Dolo 650"', $out);
        $this->assertStringNotContainsString('#stock,', $out);
        $this->assertStringNotContainsString('Sample', $out);
    }
}
