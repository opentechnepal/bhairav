<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductPrimaryImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_primary_image_uses_eager_loaded_images_without_extra_queries(): void
    {
        $shop = Shop::factory()->create();
        $products = Product::factory()->count(3)->create(['shop_id' => $shop->id]);

        foreach ($products as $index => $product) {
            ProductImage::create([
                'product_id' => $product->id,
                'path' => "products/test-{$index}.jpg",
                'sort_order' => 0,
                'is_primary' => true,
            ]);
        }

        $loaded = Product::with('images')->whereIn('id', $products->pluck('id'))->get();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $loaded->each(fn (Product $product) => $product->primaryImage());

        $this->assertCount(0, DB::getQueryLog());
    }

    public function test_primary_image_prefers_is_primary_when_loaded_from_collection(): void
    {
        $product = Product::factory()->create();

        ProductImage::create([
            'product_id' => $product->id,
            'path' => 'products/secondary.jpg',
            'sort_order' => 0,
            'is_primary' => false,
        ]);

        $primary = ProductImage::create([
            'product_id' => $product->id,
            'path' => 'products/primary.jpg',
            'sort_order' => 1,
            'is_primary' => true,
        ]);

        $product->load('images');

        $this->assertTrue($product->primaryImage()->is($primary));
    }
}
