<?php

namespace App\Services;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

class AuthTokenService
{
    /**
     * @return list<string>
     */
    public function tokenAbilities(): array
    {
        return [config('sanctum.token_ability', 'mobile-app')];
    }

    public function issue(User $user, string $name = 'mobile', bool $singleSession = false): array
    {
        if ($singleSession && config('sanctum.single_session', true)) {
            $user->tokens()->delete();
        }

        $accessToken = $user->createToken($name, $this->tokenAbilities());
        $expiresAt = $this->resolveExpiration($accessToken);

        return [
            'user' => new UserResource($user),
            'token' => $accessToken->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt?->toIso8601String(),
        ];
    }

    public function refresh(User $user, ?PersonalAccessToken $currentToken): array
    {
        if ($currentToken) {
            $currentToken->delete();
        }

        return $this->issue($user);
    }

    protected function resolveExpiration(NewAccessToken $accessToken): ?Carbon
    {
        $expirationMinutes = config('sanctum.expiration');

        if ($expirationMinutes === null) {
            return $accessToken->accessToken->expires_at;
        }

        return now()->addMinutes((int) $expirationMinutes);
    }
}
