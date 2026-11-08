<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class ApiAddressTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function shop(): Shop
    {
        return Shop::where('slug', 'default')->firstOrFail();
    }

    public function test_address_crud_and_default(): void
    {
        $user = User::factory()->create();
        $this->actingAsApiUser($user);

        $create = $this->postJson('/api/v1/addresses', [
            'name' => 'Ram',
            'phone' => '9812345678',
            'province' => 'Bagmati',
            'district' => 'Kathmandu',
            'street' => 'Thamel',
            'is_default' => true,
        ]);

        $create->assertCreated();
        $id = $create->json('data.id');

        $this->postJson('/api/v1/addresses', [
            'name' => 'Sita',
            'phone' => '9898765432',
            'province' => 'Bagmati',
            'district' => 'Lalitpur',
            'street' => 'Patan',
            'is_default' => true,
        ])->assertCreated();

        $this->assertFalse(Address::find($id)->is_default);

        $this->getJson('/api/v1/addresses')
            ->assertSuccessful()
            ->assertJsonCount(2, 'data');

        $this->deleteJson('/api/v1/addresses/'.$id)->assertSuccessful();
    }

    public function test_checkout_with_address_id(): void
    {
        $user = User::factory()->create(['email' => 'checkout@example.com']);
        $this->actingAsApiUser($user);

        $address = Address::create([
            'user_id' => $user->id,
            'name' => 'From Book',
            'phone' => '9811111111',
            'province' => 'Bagmati',
            'district' => 'Kathmandu',
            'street' => 'Durbar Marg',
            'is_default' => true,
        ]);

        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Addr Product',
            'slug' => 'addr-product',
            'price' => 200,
            'stock_quantity' => 5,
        ]);

        $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertOk();

        $this->postJson('/api/v1/checkout', [
            'address_id' => $address->id,
            'payment_gateway' => 'cod',
        ])
            ->assertCreated()
            ->assertJsonPath('data.shipping_address.street', 'Durbar Marg');
    }
}
