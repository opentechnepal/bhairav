<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/account/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create(['phone' => '9812345678']);

        $response = $this
            ->actingAs($user)
            ->from('/account/profile')
            ->patch('/account/profile', [
                'name' => 'Test User',
                'phone' => '9800000001',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/account/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('9800000001', $user->phone);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_email_address_is_not_changed_by_profile_update(): void
    {
        $user = User::factory()->create(['phone' => '9812345678']);
        $originalEmail = $user->email;

        $response = $this
            ->actingAs($user)
            ->from('/account/profile')
            ->patch('/account/profile', [
                'name' => 'Test User',
                'email' => 'attacker@example.com',
                'phone' => '9800000002',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/account/profile');

        $this->assertSame($originalEmail, $user->refresh()->email);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/account/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/account/profile')
            ->delete('/account/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/account/profile');

        $this->assertNotNull($user->fresh());
    }
}
