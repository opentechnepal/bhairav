<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class AccountPagesTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_authenticated_user_can_open_account_profile(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('account.profile.edit'))
            ->assertOk()
            ->assertSee('Personal information', false);
    }

    public function test_account_profile_requires_login(): void
    {
        $this->get(route('account.profile.edit'))
            ->assertRedirect(route('login'));
    }

    public function test_legacy_profile_url_redirects_to_account(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get('/profile')
            ->assertRedirect('/account/profile');
    }

    public function test_storefront_header_shows_account_menu_when_logged_in(): void
    {
        $user = User::factory()->create([
            'name' => 'Test Customer',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Test Customer', false)
            ->assertSee('Log out', false)
            ->assertSee(route('account.profile.edit'), false);
    }
}
