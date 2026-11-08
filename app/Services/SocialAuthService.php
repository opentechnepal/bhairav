<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Resolves Google sign-in to a local user: match by google_id, link by email, or create.
 * Never grants is_admin or merchant roles automatically.
 */
class SocialAuthService
{
    /**
     * @return array{google_id: string, email: string, name: string, avatar: ?string, email_verified: bool}
     */
    public function verifyIdToken(string $idToken): array
    {
        $response = Http::get('https://oauth2.googleapis.com/tokeninfo', [
            'id_token' => $idToken,
        ]);

        if (! $response->successful()) {
            throw new InvalidArgumentException('Invalid Google ID token.');
        }

        $payload = $response->json();

        $clientId = config('services.google.client_id');

        if (! $clientId || ($payload['aud'] ?? null) !== $clientId) {
            throw new InvalidArgumentException('Google ID token audience mismatch.');
        }

        if (empty($payload['sub']) || empty($payload['email'])) {
            throw new InvalidArgumentException('Google ID token is missing required claims.');
        }

        return [
            'google_id' => $payload['sub'],
            'email' => $payload['email'],
            'name' => $payload['name'] ?? Str::before($payload['email'], '@'),
            'avatar' => $payload['picture'] ?? null,
            'email_verified' => filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ];
    }

    /**
     * @param  array{google_id: string, email: string, name: string, avatar: ?string, email_verified: bool}  $googleUser
     */
    public function findOrCreateFromGoogle(array $googleUser): User
    {
        $user = User::query()->where('google_id', $googleUser['google_id'])->first();

        if ($user) {
            return $this->syncGoogleProfile($user, $googleUser);
        }

        $user = User::query()->where('email', $googleUser['email'])->first();

        if ($user) {
            return $this->linkGoogleAccount($user, $googleUser);
        }

        return $this->createFromGoogle($googleUser);
    }

    /**
     * @param  array{google_id: string, email: string, name: string, avatar: ?string, email_verified: bool}  $googleUser
     */
    protected function syncGoogleProfile(User $user, array $googleUser): User
    {
        $user->fill([
            'avatar' => $googleUser['avatar'],
        ]);

        if ($googleUser['email_verified'] && ! $user->email_verified_at) {
            $user->email_verified_at = now();
        }

        $user->save();

        return $user;
    }

    /**
     * @param  array{google_id: string, email: string, name: string, avatar: ?string, email_verified: bool}  $googleUser
     */
    protected function linkGoogleAccount(User $user, array $googleUser): User
    {
        if ($user->google_id && $user->google_id !== $googleUser['google_id']) {
            throw new RuntimeException('This email is linked to a different Google account.');
        }

        $user->fill([
            'google_id' => $googleUser['google_id'],
            'avatar' => $googleUser['avatar'] ?? $user->avatar,
        ]);

        if ($googleUser['email_verified'] && ! $user->email_verified_at) {
            $user->email_verified_at = now();
        }

        $user->save();

        return $user;
    }

    /**
     * @param  array{google_id: string, email: string, name: string, avatar: ?string, email_verified: bool}  $googleUser
     */
    protected function createFromGoogle(array $googleUser): User
    {
        return User::create([
            'name' => $googleUser['name'],
            'email' => $googleUser['email'],
            'google_id' => $googleUser['google_id'],
            'avatar' => $googleUser['avatar'],
            'password' => Str::random(32),
            'email_verified_at' => $googleUser['email_verified'] ? now() : null,
        ]);
    }
}
