<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class CustomerCrudTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDefaultShop();
    }

    protected function shop(): Shop
    {
        return Shop::where('slug', 'default')->firstOrFail();
    }

    protected function product(string $slug = 'crud-product'): Product
    {
        return Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'CRUD Product',
            'slug' => $slug,
            'price' => 250,
            'stock_quantity' => 50,
            'is_active' => true,
        ]);
    }

    public function test_user_can_register_with_optional_phone(): void
    {
        $this->post(route('register'), [
            'name' => 'New Shopper',
            'email' => 'newshopper@example.com',
            'phone' => '9811223344',
            'password' => 'Password1!',
            'password_confirmation' => 'Password1!',
        ])->assertRedirect(route('verification.notice'));

        $this->assertDatabaseHas('users', [
            'email' => 'newshopper@example.com',
            'phone' => '9811223344',
        ]);
    }

    public function test_verified_user_can_update_profile_and_change_password(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'phone' => '9811111111',
        ]);

        $this->actingAs($user)
            ->patch(route('account.profile.update'), [
                'name' => 'Updated Name',
            ])
            ->assertSessionHasErrors('phone');

        $this->actingAs($user)
            ->patch(route('account.profile.update'), [
                'name' => 'Updated Name',
                'phone' => '9822222222',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'phone' => '9822222222',
        ]);

        $this->actingAs($user)
            ->patch(route('account.profile.password'), [
                'current_password' => 'password',
                'password' => 'NewPassword1!',
                'password_confirmation' => 'NewPassword1!',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('NewPassword1!', $user->fresh()->password));
    }

    public function test_verified_user_can_upload_and_remove_profile_photo(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension required for avatar uploads.');
        }

        Storage::fake('public');

        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->patch(route('account.profile.update'), [
                'name' => $user->name,
                'phone' => $user->phone,
                'avatar' => UploadedFile::fake()->image('avatar.jpg', 200, 200),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertNotNull($user->avatar);
        Storage::disk('public')->assertExists($user->avatar);

        $this->actingAs($user)
            ->patch(route('account.profile.update'), [
                'name' => $user->name,
                'phone' => $user->phone,
                'remove_avatar' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNull($user->fresh()->avatar);
    }

    public function test_user_can_manage_addresses_on_web(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->post(route('account.addresses.store'), [
                'first_name' => 'Home',
                'last_name' => 'Address',
                'phone' => '9812345678',
                'province' => 'Bagmati',
                'district' => 'Kathmandu',
                'street' => 'Thamel',
                'is_default' => true,
            ])
            ->assertRedirect(route('account.addresses.index'));

        $address = Address::where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)
            ->patch(route('account.addresses.update', $address), [
                'first_name' => 'Office',
                'last_name' => 'Address',
                'phone' => '9898765432',
                'province' => 'Bagmati',
                'district' => 'Lalitpur',
                'street' => 'Patan',
                'is_default' => true,
            ])
            ->assertRedirect(route('account.addresses.index'));

        $this->assertDatabaseHas('addresses', [
            'id' => $address->id,
            'street' => 'Patan',
        ]);

        $this->actingAs($user)
            ->delete(route('account.addresses.destroy', $address))
            ->assertRedirect(route('account.addresses.index'));

        $this->assertDatabaseMissing('addresses', ['id' => $address->id]);
    }

    public function test_verified_customer_full_cart_checkout_and_cancel_flow(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'phone' => '9812345678',
        ]);
        $product = $this->product();

        $this->actingAs($user)
            ->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect(route('cart.index'));

        $cartItem = CartItem::query()->whereHas('cart', fn ($q) => $q->where('user_id', $user->id))->firstOrFail();

        $this->actingAs($user)
            ->patch(route('cart.items.update', $cartItem), ['quantity' => 1])
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('checkout.address'))
            ->assertOk();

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
            ->get(route('checkout.review'))
            ->assertOk()
            ->assertSee('Cash on Delivery', false)
            ->assertSee('eSewa', false)
            ->assertSee('Khalti', false);

        $this->actingAs($user)
            ->post(route('checkout.store'), ['payment_method' => 'cod'])
            ->assertRedirect();

        $order = $user->orders()->latest('id')->firstOrFail();

        $this->actingAs($user)
            ->get(route('account.orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number, false);

        $this->actingAs($user)
            ->post(route('account.orders.cancel', $order), [
                'reason_code' => 'changed_mind',
            ])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_user_can_delete_account(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->delete(route('account.profile.destroy'), [
                'password' => 'password',
            ])
            ->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_api_user_can_change_password_while_logged_in(): void
    {
        $user = User::factory()->create();

        $this->actingAsApiUser($user);

        $this->patchJson('/api/v1/profile/password', [
            'current_password' => 'password',
            'password' => 'Password9!',
            'password_confirmation' => 'Password9!',
        ])
            ->assertOk()
            ->assertJsonPath('data.message', 'Password updated.');

        $this->assertTrue(Hash::check('Password9!', $user->fresh()->password));
    }
}
