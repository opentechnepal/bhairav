<?php

namespace Tests\Feature;

use App\Enums\CouponType;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class ApiCartTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function shop(): Shop
    {
        return Shop::where('slug', 'default')->firstOrFail();
    }

    protected function deviceHeaders(string $id = 'flutter-test-device'): array
    {
        return ['X-Device-Id' => $id];
    }

    public function test_authenticated_user_can_view_empty_cart(): void
    {
        $this->actingAsApiUser(User::factory()->create());

        $this->getJson('/api/v1/cart')
            ->assertSuccessful()
            ->assertJsonPath('data.item_count', 0)
            ->assertJsonPath('data.subtotal', 0)
            ->assertJsonPath('data.total', 0);
    }

    public function test_guest_cart_requires_device_id(): void
    {
        $this->getJson('/api/v1/cart')->assertUnauthorized();
    }

    public function test_guest_can_use_cart_with_device_id(): void
    {
        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Guest Product',
            'slug' => 'guest-product',
            'price' => 300,
            'stock_quantity' => 5,
        ]);

        $this->withHeaders($this->deviceHeaders())
            ->postJson('/api/v1/cart/items', [
                'product_id' => $product->id,
                'quantity' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('data.item_count', 1)
            ->assertJsonPath('data.subtotal', 300);

        $this->withHeaders($this->deviceHeaders())
            ->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.items.0.product.name', 'Guest Product');
    }

    public function test_cart_crud_flow(): void
    {
        $this->actingAsApiUser(User::factory()->create());

        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'API Product',
            'slug' => 'api-product',
            'price' => 500,
            'stock_quantity' => 10,
        ]);

        $add = $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $add->assertOk()
            ->assertJsonPath('data.item_count', 2)
            ->assertJsonPath('data.subtotal', 1000)
            ->assertJsonPath('data.items.0.product.name', 'API Product');

        $itemId = $add->json('data.items.0.id');

        $this->patchJson('/api/v1/cart/items/'.$itemId, ['quantity' => 3])
            ->assertOk()
            ->assertJsonPath('data.item_count', 3)
            ->assertJsonPath('data.subtotal', 1500);

        $this->deleteJson('/api/v1/cart/items/'.$itemId)
            ->assertOk()
            ->assertJsonPath('data.item_count', 0);
    }

    public function test_cart_includes_variant_fields(): void
    {
        $this->actingAsApiUser(User::factory()->create());

        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Variant Product',
            'slug' => 'variant-product',
            'price' => 100,
            'stock_quantity' => 0,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Large',
            'price' => 150,
            'stock_quantity' => 5,
        ]);

        $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('data.items.0.variant.id', $variant->id)
            ->assertJsonPath('data.items.0.variant.name', 'Large');
    }

    public function test_adding_beyond_stock_returns_422(): void
    {
        $this->actingAsApiUser(User::factory()->create());

        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Low Stock',
            'slug' => 'low-stock',
            'price' => 100,
            'stock_quantity' => 1,
        ]);

        $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id,
            'quantity' => 5,
        ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['cart']]);
    }

    public function test_coupon_apply_and_remove(): void
    {
        $this->actingAsApiUser(User::factory()->create());

        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Coupon Product',
            'slug' => 'coupon-product',
            'price' => 1000,
            'stock_quantity' => 5,
        ]);

        Coupon::create([
            'shop_id' => $this->shop()->id,
            'code' => 'SAVE10',
            'type' => CouponType::Percentage,
            'value' => 10,
            'is_active' => true,
        ]);

        $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertOk();

        $this->postJson('/api/v1/cart/coupon', ['code' => 'SAVE10'])
            ->assertOk()
            ->assertJsonPath('data.coupon.code', 'SAVE10')
            ->assertJsonPath('data.discount_amount', 100);

        $this->deleteJson('/api/v1/cart/coupon')
            ->assertOk()
            ->assertJsonPath('data.coupon', null)
            ->assertJsonPath('data.discount_amount', 0);
    }

    public function test_merge_guest_cart_after_login(): void
    {
        $user = User::factory()->create();
        $deviceId = 'merge-device-001';

        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Merge Product',
            'slug' => 'merge-product',
            'price' => 200,
            'stock_quantity' => 10,
        ]);

        $this->withHeaders($this->deviceHeaders($deviceId))
            ->postJson('/api/v1/cart/items', [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertOk();

        $this->actingAsApiUser($user)
            ->postJson('/api/v1/cart/merge', ['session_id' => $deviceId])
            ->assertOk()
            ->assertJsonPath('data.item_count', 2);

        $this->actingAsApiUser($user)
            ->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.item_count', 2);
    }
}
