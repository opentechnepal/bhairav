<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Services\CartService;
use App\Support\ShopContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class WebCheckoutRoutesTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_checkout_address_page_renders_without_missing_route(): void
    {
        $shop = Shop::where('slug', 'default')->firstOrFail();
        $user = User::factory()->create(['email_verified_at' => now()]);
        $product = Product::create([
            'shop_id' => $shop->id,
            'name' => 'Checkout Product',
            'slug' => 'checkout-product',
            'price' => 500,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($user);
        app(ShopContext::class)->set($shop);
        app(CartService::class)->addProduct($product, 1);

        $this->get(route('checkout.address'))
            ->assertOk()
            ->assertSee(route('checkout.address.store'), false);
    }

    public function test_checkout_address_prefills_districts_when_default_address_has_province(): void
    {
        $shop = Shop::where('slug', 'default')->firstOrFail();
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'phone' => '9812345678',
        ]);
        Address::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'phone' => '9812345678',
            'province' => 'Bagmati Province',
            'district' => 'Kathmandu',
            'street' => 'Thamel',
            'is_default' => true,
        ]);
        $product = Product::create([
            'shop_id' => $shop->id,
            'name' => 'Checkout Product',
            'slug' => 'checkout-product-prefill',
            'price' => 500,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($user);
        app(ShopContext::class)->set($shop);
        app(CartService::class)->addProduct($product, 1);

        $this->get(route('checkout.address'))
            ->assertOk()
            ->assertSee('value="Bagmati" selected', false)
            ->assertSee('provinceEl.dispatchEvent(new Event(\'change\'))', false)
            ->assertSee('const selectedDistrict = "Kathmandu"', false);
    }

    public function test_checkout_address_store_redirects_to_review(): void
    {
        $shop = Shop::where('slug', 'default')->firstOrFail();
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'phone' => '9812345678',
        ]);
        $product = Product::create([
            'shop_id' => $shop->id,
            'name' => 'Checkout Product',
            'slug' => 'checkout-product-2',
            'price' => 500,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($user);
        app(ShopContext::class)->set($shop);
        app(CartService::class)->addProduct($product, 1);

        $this->post(route('checkout.address.store'), [
            'first_name' => 'Test',
            'last_name' => 'Customer',
            'phone' => '9812345678',
            'province' => 'Bagmati',
            'district' => 'Kathmandu',
            'street' => 'Thamel',
            'country_code' => 'NP',
        ])->assertRedirect(route('checkout.review'));
    }
}
