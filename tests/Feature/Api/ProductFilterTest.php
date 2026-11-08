<?php

namespace Tests\Feature\Api;

use App\Models\Product;
use App\Models\Shop;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class ProductFilterTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function shop(): Shop
    {
        return Shop::where('slug', 'default')->firstOrFail();
    }

    public function test_featured_filter_returns_only_featured_products(): void
    {
        $shopId = $this->shop()->id;

        Product::create([
            'shop_id' => $shopId,
            'name' => 'Featured Game',
            'slug' => 'featured-game',
            'price' => 5000,
            'stock_quantity' => 5,
            'is_featured' => true,
        ]);

        Product::create([
            'shop_id' => $shopId,
            'name' => 'Regular Game',
            'slug' => 'regular-game',
            'price' => 2000,
            'stock_quantity' => 5,
            'is_featured' => false,
        ]);

        $response = $this->getJson('/api/v1/products?featured=1');

        $response->assertOk();
        $names = collect($response->json('data'))->pluck('name')->all();

        $this->assertContains('Featured Game', $names);
        $this->assertNotContains('Regular Game', $names);
    }

    public function test_price_range_filter_limits_results(): void
    {
        $shopId = $this->shop()->id;

        Product::create([
            'shop_id' => $shopId,
            'name' => 'Cheap Game',
            'slug' => 'cheap-game',
            'price' => 999,
            'stock_quantity' => 5,
        ]);

        Product::create([
            'shop_id' => $shopId,
            'name' => 'Premium Game',
            'slug' => 'premium-game',
            'price' => 9999,
            'stock_quantity' => 5,
        ]);

        $response = $this->getJson('/api/v1/products?min_price=500&max_price=5000');

        $response->assertOk();
        $names = collect($response->json('data'))->pluck('name')->all();

        $this->assertContains('Cheap Game', $names);
        $this->assertNotContains('Premium Game', $names);
    }

    public function test_in_stock_filter_excludes_out_of_stock_products(): void
    {
        $shopId = $this->shop()->id;

        Product::create([
            'shop_id' => $shopId,
            'name' => 'Available Game',
            'slug' => 'available-game',
            'price' => 1500,
            'stock_quantity' => 4,
            'track_stock' => true,
        ]);

        Product::create([
            'shop_id' => $shopId,
            'name' => 'Sold Out Game',
            'slug' => 'sold-out-game',
            'price' => 1500,
            'stock_quantity' => 0,
            'track_stock' => true,
        ]);

        $response = $this->getJson('/api/v1/products?in_stock=1');

        $response->assertOk();
        $names = collect($response->json('data'))->pluck('name')->all();

        $this->assertContains('Available Game', $names);
        $this->assertNotContains('Sold Out Game', $names);
    }

    public function test_tag_filter_returns_matching_products(): void
    {
        $shopId = $this->shop()->id;

        $tagged = Product::create([
            'shop_id' => $shopId,
            'name' => 'RPG Game',
            'slug' => 'rpg-game',
            'price' => 2500,
            'stock_quantity' => 5,
        ]);

        Product::create([
            'shop_id' => $shopId,
            'name' => 'Racing Game',
            'slug' => 'racing-game',
            'price' => 2500,
            'stock_quantity' => 5,
        ]);

        $tag = Tag::create([
            'shop_id' => $shopId,
            'name' => 'RPG',
            'slug' => 'rpg',
        ]);
        $tagged->tags()->attach($tag);

        $response = $this->getJson('/api/v1/products?tag=rpg');

        $response->assertOk();
        $names = collect($response->json('data'))->pluck('name')->all();

        $this->assertSame(['RPG Game'], $names);
    }

    public function test_on_sale_filter_returns_only_discounted_products(): void
    {
        $shopId = $this->shop()->id;

        Product::create([
            'shop_id' => $shopId,
            'name' => 'Discounted Game',
            'slug' => 'discounted-game',
            'price' => 1500,
            'compare_price' => 2500,
            'cost_price' => 900,
            'stock_quantity' => 5,
        ]);

        Product::create([
            'shop_id' => $shopId,
            'name' => 'Full Price Game',
            'slug' => 'full-price-game',
            'price' => 2000,
            'compare_price' => null,
            'stock_quantity' => 5,
        ]);

        $response = $this->getJson('/api/v1/products?on_sale=1');

        $response->assertOk();
        $names = collect($response->json('data'))->pluck('name')->all();

        $this->assertContains('Discounted Game', $names);
        $this->assertNotContains('Full Price Game', $names);

        $first = collect($response->json('data'))->firstWhere('name', 'Discounted Game');
        $this->assertNotNull($first);
        $this->assertArrayNotHasKey('cost_price', $first);
        $this->assertArrayNotHasKey('admin_notes', $first);
    }

    public function test_search_results_honor_on_sale_filter(): void
    {
        $shopId = $this->shop()->id;

        Product::create([
            'shop_id' => $shopId,
            'name' => 'Searchable Sale Game',
            'slug' => 'searchable-sale-game',
            'price' => 1500,
            'compare_price' => 2500,
            'stock_quantity' => 5,
        ]);

        Product::create([
            'shop_id' => $shopId,
            'name' => 'Searchable Full Price Game',
            'slug' => 'searchable-full-price-game',
            'price' => 1500,
            'stock_quantity' => 5,
        ]);

        $response = $this->getJson('/api/v1/products?q=Searchable&on_sale=1');

        $response->assertOk();
        $names = collect($response->json('data'))->pluck('name')->all();

        $this->assertContains('Searchable Sale Game', $names);
        $this->assertNotContains('Searchable Full Price Game', $names);
    }

    public function test_search_results_honor_featured_filter(): void
    {
        $shopId = $this->shop()->id;

        Product::create([
            'shop_id' => $shopId,
            'name' => 'Searchable Featured Game',
            'slug' => 'searchable-featured-game',
            'price' => 3000,
            'stock_quantity' => 5,
            'is_featured' => true,
        ]);

        Product::create([
            'shop_id' => $shopId,
            'name' => 'Searchable Regular Game',
            'slug' => 'searchable-regular-game',
            'price' => 3000,
            'stock_quantity' => 5,
            'is_featured' => false,
        ]);

        $response = $this->getJson('/api/v1/products?q=Searchable&featured=1');

        $response->assertOk();
        $names = collect($response->json('data'))->pluck('name')->all();

        $this->assertContains('Searchable Featured Game', $names);
        $this->assertNotContains('Searchable Regular Game', $names);
    }
}
