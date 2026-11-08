<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class WebUserFlowTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function shop(): Shop
    {
        return Shop::where('slug', 'default')->firstOrFail();
    }

    protected function verifiedCustomer(): User
    {
        return User::factory()->create([
            'email' => 'customer@nepalshop.test',
            'email_verified_at' => now(),
            'phone' => '9812345678',
        ]);
    }

    public function test_guest_browse_add_to_cart_and_login_keeps_cart(): void
    {
        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Flow Tea',
            'slug' => 'flow-tea',
            'price' => 360,
            'stock_quantity' => 20,
            'is_active' => true,
        ]);

        // Keep a stable guest cart key across requests: the array session driver
        // otherwise mints a new id per request, so the cart cannot be found after login.
        $this->withHeader('X-Device-Id', 'web-flow-device');

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertRedirect(route('cart.index'));

        $user = $this->verifiedCustomer();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->actingAs($user)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Flow Tea', false)
            ->assertSee('Checkout', false);
    }

    public function test_verified_customer_can_complete_cod_checkout_on_web(): void
    {
        $user = $this->verifiedCustomer();
        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Flow Rice',
            'slug' => 'flow-rice',
            'price' => 500,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 1])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($user)
            ->get(route('checkout.address'))
            ->assertOk()
            ->assertSee('checkout-province', false);

        $this->actingAs($user)
            ->post(route('checkout.address.store'), [
                'first_name' => 'Test',
                'last_name' => 'Customer',
                'phone' => '9812345678',
                'province' => 'Bagmati',
                'district' => 'Kathmandu',
                'street' => 'Thamel',
                'country_code' => 'NP',
            ])
            ->assertRedirect(route('checkout.review'));

        $this->actingAs($user)
            ->post(route('checkout.store'), ['payment_method' => 'cod'])
            ->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'customer_phone' => '9812345678',
        ]);
    }

    public function test_shop_catalog_supports_htmx_category_filter(): void
    {
        Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Listed Item',
            'slug' => 'listed-item',
            'price' => 100,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);

        $this->withHeaders(['HX-Request' => 'true'])
            ->get(route('products.index', ['category' => 'pc-games']))
            ->assertOk()
            ->assertSee('id="shop-catalog"', false);
    }

    public function test_guest_is_redirected_to_login_for_checkout(): void
    {
        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Guest Item',
            'slug' => 'guest-item',
            'price' => 200,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->get(route('checkout.address'))
            ->assertRedirect(route('login'));
    }
}
