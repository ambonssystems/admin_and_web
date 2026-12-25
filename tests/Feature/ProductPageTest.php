<?php

namespace Tests\Feature;

use App\Services\Products;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_product_card_opens_its_own_page(): void
    {
        $home = $this->get('/')->assertOk();
        $this->assertNotEmpty(Products::all());
        foreach (Products::all() as $p) {
            $home->assertSee(route('products.show', $p['slug']), false);
            $this->get('/products/' . $p['slug'])->assertOk()->assertSee($p['name'])->assertSee($p['demo'], false);
        }
        $this->get('/products/nope')->assertNotFound();
    }
}
