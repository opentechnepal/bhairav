<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $oldSessionId = session()->getId();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '9812345678',
            'password' => 'Password1!',
            'password_confirmation' => 'Password1!',
        ]);

        $this->assertAuthenticated();
        $this->assertNotSame($oldSessionId, session()->getId());
        $response->assertRedirect(route('verification.notice', absolute: false));
    }

    public function test_registration_requires_phone(): void
    {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'no-phone@example.com',
            'password' => 'Password1!',
            'password_confirmation' => 'Password1!',
        ])->assertSessionHasErrors('phone');

        $this->assertGuest();
    }
}
