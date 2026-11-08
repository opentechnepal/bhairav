<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function shop(): Shop
    {
        return Shop::where('slug', 'default')->firstOrFail();
    }

    public function test_exact_name_match_returns_product(): void
    {
        Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Himalayan Basmati Rice',
            'slug' => 'himalayan-basmati-rice',
            'price' => 450,
            'stock_quantity' => 20,
        ]);

        $this->get(route('products.index', ['q' => 'Himalayan Basmati Rice']))
            ->assertOk()
            ->assertSee('Himalayan Basmati Rice', false);
    }

    public function test_token_search_matches_multi_word_product_names(): void
    {
        Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Organic Brown Rice 5kg',
            'slug' => 'organic-brown-rice',
            'price' => 800,
            'stock_quantity' => 5,
        ]);

        $this->get(route('products.index', ['q' => 'rice brown']))
            ->assertOk()
            ->assertSee('Organic Brown Rice 5kg', false);
    }

    public function test_sku_search_returns_product(): void
    {
        Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'USB Cable',
            'slug' => 'usb-cable',
            'sku' => 'ELEC-USB-01',
            'price' => 250,
            'stock_quantity' => 50,
        ]);

        $this->get(route('products.index', ['q' => 'ELEC-USB']))
            ->assertOk()
            ->assertSee('USB Cable', false);
    }

    public function test_typo_returns_fuzzy_similar_product(): void
    {
        Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Toor Dal 1kg',
            'slug' => 'toor-dal',
            'price' => 180,
            'stock_quantity' => 30,
        ]);

        $this->get(route('products.index', ['q' => 'daal']))
            ->assertOk()
            ->assertSee('Toor Dal 1kg', false)
            ->assertSee('similar results', false);
    }

    public function test_suggest_endpoint_returns_matching_products(): void
    {
        Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Ginger Tea Pack',
            'slug' => 'ginger-tea',
            'price' => 120,
            'stock_quantity' => 15,
        ]);

        $this->get(route('products.suggest', ['q' => 'ginger']))
            ->assertOk()
            ->assertSee('Ginger Tea Pack', false);
    }

    public function test_category_name_is_searchable(): void
    {
        $category = Category::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Groceries',
            'slug' => 'groceries',
            'is_active' => true,
        ]);

        Product::create([
            'shop_id' => $this->shop()->id,
            'category_id' => $category->id,
            'name' => 'Mystery Box',
            'slug' => 'mystery-box',
            'price' => 99,
            'stock_quantity' => 1,
        ]);

        $this->get(route('products.index', ['q' => 'groceries']))
            ->assertOk()
            ->assertSee('Mystery Box', false);
    }

    public function test_api_search_uses_same_service(): void
    {
        $this->actingAsApiUser(User::factory()->create());

        Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'API Searchable Item',
            'slug' => 'api-searchable',
            'price' => 300,
            'stock_quantity' => 5,
        ]);

        $this->getJson('/api/v1/products?q=API+Searchable')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'API Searchable Item');
    }
}
