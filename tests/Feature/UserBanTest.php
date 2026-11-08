<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class UserBanTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_banned_user_cannot_log_in_on_web(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user->forceFill(['is_banned' => true])->save();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_banned_user_is_logged_out_on_storefront(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)->get(route('account.profile.edit'))->assertOk();

        $user->forceFill(['is_banned' => true])->save();

        $this->actingAs($user->fresh())
            ->get(route('account.profile.edit'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_created_customer_is_linked_to_shop_without_staff_roles(): void
    {
        $shop = Shop::where('slug', 'default')->firstOrFail();

        $created = User::factory()->create([
            'email' => 'helped-customer@example.test',
            'email_verified_at' => now(),
        ]);

        $created->shops()->syncWithoutDetaching([$shop->id => ['role' => 'customer']]);

        $this->assertFalse($created->hasAnyRole(['super_admin', 'merchant', 'marketing']));
        $this->assertTrue($created->shops()->where('shops.id', $shop->id)->wherePivot('role', 'customer')->exists());
    }
}
