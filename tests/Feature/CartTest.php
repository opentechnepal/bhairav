<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Shop;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function shop(): Shop
    {
        return Shop::where('slug', 'default')->firstOrFail();
    }

    public function test_guest_can_add_product_to_cart(): void
    {
        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Test Product',
            'slug' => 'test-product',
            'price' => 500,
            'stock_quantity' => 10,
        ]);

        $response = $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $response->assertRedirect(route('cart.index'));
        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }

    public function test_cart_page_is_accessible(): void
    {
        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('id="cart-toggle"', false)
            ->assertSee('hx-get="'.route('cart.drawer').'"', false);
    }

    public function test_cart_drawer_renders_from_header_htmx_request(): void
    {
        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Drawer Product',
            'slug' => 'drawer-product',
            'price' => 500,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        $this->withHeader('X-Device-Id', 'drawer-test-device');

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->get(route('cart.drawer'), ['HX-Request' => 'true'])
            ->assertOk()
            ->assertSee('cart-drawer-root', false)
            ->assertSee('Drawer Product', false)
            ->assertSee('hx-target="#cart-sidebar"', false);
    }

    public function test_guest_can_add_product_variant_to_cart(): void
    {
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

        $response = $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $response->assertRedirect(route('cart.index'));
        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);
    }

    public function test_variant_product_requires_variant_id_when_adding_to_cart(): void
    {
        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Variant Product',
            'slug' => 'variant-product-required',
            'price' => 100,
            'stock_quantity' => 0,
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Medium',
            'price' => 120,
            'stock_quantity' => 3,
        ]);

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_catalog_product_card_shows_add_to_cart_for_variant_products(): void
    {
        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Sized Tee',
            'slug' => 'sized-tee',
            'price' => 900,
            'stock_quantity' => 0,
            'is_active' => true,
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'M',
            'price' => 900,
            'stock_quantity' => 4,
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'L',
            'price' => 900,
            'stock_quantity' => 2,
        ]);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('name="variant_id"', false)
            ->assertSee('Add to cart', false)
            ->assertDontSee('View details', false);
    }

    public function test_cart_subtotal_calculation(): void
    {
        $user = User::factory()->create();
        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Item',
            'slug' => 'item',
            'price' => 250,
            'stock_quantity' => 5,
        ]);

        $this->actingAs($user)
            ->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect();

        $cart = app(CartService::class)->getOrCreateCart();
        $this->assertEquals(500.0, $cart->subtotal());
    }

    public function test_cart_page_quantity_update_returns_line_partial_not_drawer(): void
    {
        $user = User::factory()->create();
        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Qty Item',
            'slug' => 'qty-item',
            'price' => 425,
            'stock_quantity' => 10,
        ]);

        $this->actingAs($user)
            ->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 1]);

        $cartItem = app(CartService::class)->getCart()->items()->firstOrFail();

        $this->patch(route('cart.items.update', $cartItem), ['quantity' => 3], [
            'HX-Request' => 'true',
            'HX-Current-URL' => route('cart.index'),
        ])
            ->assertOk()
            ->assertSee('id="cart-line-'.$cartItem->id.'"', false)
            ->assertSee('Rs. 1,275.00', false)
            ->assertDontSee('Your cart', false);
    }

    public function test_inline_htmx_cart_add_returns_toast_trigger(): void
    {
        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Toast Product',
            'slug' => 'toast-product',
            'price' => 999,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);

        $response = $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ], [
            'HX-Request' => 'true',
            'HX-Reswap' => 'none',
        ]);

        $response->assertNoContent();
        $this->assertStringContainsString('showToast', (string) $response->headers->get('HX-Trigger'));
        $this->assertStringContainsString('Toast Product', (string) $response->headers->get('HX-Trigger'));
    }
}
