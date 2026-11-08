<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function fakeGoogleToken(string $sub, string $email, ?string $name = null): void
    {
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response([
                'sub' => $sub,
                'email' => $email,
                'name' => $name ?? 'Google User',
                'aud' => 'test-google-client-id',
                'email_verified' => 'true',
                'picture' => 'https://example.com/avatar.jpg',
            ]),
        ]);
    }

    public function test_google_auth_creates_new_user(): void
    {
        $this->fakeGoogleToken('google-sub-1', 'newgoogle@test.com');

        $response = $this->postJson('/api/v1/auth/google', [
            'id_token' => 'fake-token',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.email', 'newgoogle@test.com')
            ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'name', 'email']]]);

        $this->assertDatabaseHas('users', [
            'email' => 'newgoogle@test.com',
            'google_id' => 'google-sub-1',
        ]);
    }

    public function test_google_auth_links_existing_email(): void
    {
        $user = User::factory()->create([
            'email' => 'existing@test.com',
            'google_id' => null,
        ]);

        $this->fakeGoogleToken('google-sub-2', 'existing@test.com');

        $response = $this->postJson('/api/v1/auth/google', [
            'id_token' => 'fake-token',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.id', $user->id);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'google_id' => 'google-sub-2',
        ]);
    }

    public function test_google_auth_logs_in_existing_google_user(): void
    {
        $user = User::factory()->create([
            'email' => 'linked@test.com',
            'google_id' => 'google-sub-3',
        ]);

        $this->fakeGoogleToken('google-sub-3', 'linked@test.com');

        $response = $this->postJson('/api/v1/auth/google', [
            'id_token' => 'fake-token',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.id', $user->id);
    }
}
