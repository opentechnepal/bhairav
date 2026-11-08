<?php

namespace Tests\Feature;

use App\Mail\EmailVerificationOtpMail;
use App\Mail\PasswordResetOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function validPassword(): string
    {
        return 'Password1!';
    }

    public function test_register_returns_token_payload(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'API User',
            'email' => 'api-user@example.com',
            'phone' => '9812345678',
            'password' => $this->validPassword(),
            'password_confirmation' => $this->validPassword(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'api-user@example.com')
            ->assertJsonStructure(['data' => ['user', 'token', 'token_type', 'expires_at']]);

        Mail::assertSent(EmailVerificationOtpMail::class);
    }

    public function test_register_requires_phone(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'API User',
            'email' => 'no-phone@example.com',
            'password' => $this->validPassword(),
            'password_confirmation' => $this->validPassword(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_login_returns_invalid_credentials_without_leaking_fields(): void
    {
        User::factory()->create(['email' => 'login@example.com']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'login@example.com',
            'password' => 'WrongPass1!',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid credentials');

        $this->assertDatabaseCount('login_attempts', 1);
        $this->assertDatabaseHas('login_attempts', [
            'email_hash' => hash('sha256', 'login@example.com'),
        ]);
    }

    public function test_login_success_returns_bearer_token_payload(): void
    {
        $user = User::factory()->create([
            'email' => 'success@example.com',
            'password' => Hash::make($this->validPassword()),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => $this->validPassword(),
        ])
            ->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', $user->email);
    }

    public function test_banned_user_cannot_login_via_api(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make($this->validPassword()),
        ]);
        $user->forceFill(['is_banned' => true])->save();

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => $this->validPassword(),
        ])
            ->assertForbidden()
            ->assertJsonPath('message', 'This account has been disabled.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_banned_user_cannot_use_api_and_tokens_are_revoked(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile', ['mobile-app'])->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertOk();

        $user->forceFill(['is_banned' => true])->save();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertForbidden()
            ->assertJsonPath('message', 'This account has been disabled.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_password_reset_otp_flow(): void
    {
        Mail::fake();

        $user = User::factory()->create(['email' => 'reset@example.com']);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])
            ->assertOk();

        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use ($user) {
            $verify = $this->postJson('/api/v1/auth/verify-otp', [
                'email' => $user->email,
                'code' => $mail->otp,
            ]);

            $verify->assertOk()->assertJsonStructure(['data' => ['reset_token']]);

            $resetToken = $verify->json('data.reset_token');

            $this->postJson('/api/v1/auth/reset-password', [
                'reset_token' => $resetToken,
                'password' => 'NewPass2!',
                'password_confirmation' => 'NewPass2!',
            ])->assertOk();

            return Hash::check('NewPass2!', $user->fresh()->password);
        });
    }

    public function test_refresh_rotates_token(): void
    {
        $user = User::factory()->create();
        $accessToken = $user->createToken('mobile', ['mobile-app']);
        $oldTokenId = $accessToken->accessToken->id;
        $oldPlainText = $accessToken->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$oldPlainText)
            ->postJson('/api/v1/auth/refresh')
            ->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer');

        $newToken = $response->json('data.token');

        $this->assertNotSame($oldPlainText, $newToken);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $oldTokenId]);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_logout_all_revokes_every_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile', ['mobile-app'])->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/logout-all')
            ->assertOk()
            ->assertJsonPath('data.message', 'All sessions revoked.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_unverified_user_cannot_checkout(): void
    {
        $user = User::factory()->unverified()->create();
        $this->actingAsApiUser($user);

        $this->postJson('/api/v1/checkout', [
            'name' => 'Test',
            'email' => $user->email,
            'phone' => '9812345678',
            'province' => 'Bagmati',
            'district' => 'Kathmandu',
            'street' => 'Street 1',
            'payment_gateway' => 'cod',
        ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Email verification required.');
    }

    public function test_verify_email_otp_marks_user_verified(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Fresh User',
            'email' => 'fresh@example.com',
            'phone' => '9812345678',
            'password' => $this->validPassword(),
            'password_confirmation' => $this->validPassword(),
        ])->assertCreated();

        $user = User::where('email', 'fresh@example.com')->firstOrFail();
        $capturedOtp = null;

        Mail::assertSent(EmailVerificationOtpMail::class, function (EmailVerificationOtpMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otp;

            return true;
        });

        $this->actingAsApiUser($user);

        $this->postJson('/api/v1/auth/verify-email', ['code' => $capturedOtp])
            ->assertOk();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }
}
