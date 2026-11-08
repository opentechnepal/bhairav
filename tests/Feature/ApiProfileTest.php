<?php

namespace Tests\Feature;

use App\Mail\PasswordResetOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class ApiProfileTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_me_returns_authenticated_user(): void
    {
        $user = User::factory()->create(['name' => 'Me User']);

        $this->actingAsApiUser($user);

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.name', 'Me User')
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_profile_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAsApiUser($user);

        $this->patchJson('/api/v1/profile', [
            'name' => 'Updated Name',
            'phone' => '9812345678',
            'avatar' => 'https://example.com/avatar.jpg',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.phone', '9812345678')
            ->assertJsonPath('data.avatar', 'https://example.com/avatar.jpg');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'phone' => '9812345678',
        ]);
    }

    public function test_authenticated_user_can_change_password_via_api(): void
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

    public function test_authenticated_user_can_delete_account_via_api(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile', ['mobile-app'])->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson('/api/v1/profile', [
                'password' => 'password',
            ])
            ->assertOk()
            ->assertJsonPath('data.message', 'Your account has been deleted.');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_forgot_password_sends_otp_mail(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])
            ->assertOk()
            ->assertJsonStructure(['data' => ['message']]);

        Mail::assertSent(PasswordResetOtpMail::class);
    }

    public function test_reset_password_with_valid_reset_token(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email]);

        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use ($user) {
            $verify = $this->postJson('/api/v1/auth/verify-otp', [
                'email' => $user->email,
                'code' => $mail->otp,
            ])->assertOk();

            $response = $this->postJson('/api/v1/auth/reset-password', [
                'reset_token' => $verify->json('data.reset_token'),
                'password' => 'Password9!',
                'password_confirmation' => 'Password9!',
            ]);

            $response->assertOk();

            return Hash::check('Password9!', $user->fresh()->password);
        });
    }

    public function test_logout_all_revokes_all_tokens(): void
    {
        $user = User::factory()->create();

        $otherToken = $user->createToken('other-device', ['mobile-app']);
        $currentToken = $user->createToken('current-device', ['mobile-app']);

        $this->withHeader('Authorization', 'Bearer '.$currentToken->plainTextToken)
            ->postJson('/api/v1/auth/logout-all')
            ->assertOk()
            ->assertJsonPath('data.message', 'All sessions revoked.');

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $otherToken->accessToken->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $currentToken->accessToken->id]);
    }
}
