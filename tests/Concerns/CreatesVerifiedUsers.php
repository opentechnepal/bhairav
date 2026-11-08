<?php

namespace Tests\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

trait CreatesVerifiedUsers
{
    protected function createVerifiedCustomer(array $overrides = []): User
    {
        $user = User::query()->updateOrCreate(
            ['email' => $overrides['email'] ?? 'customer@nepalshop.test'],
            array_merge([
                'name' => 'Demo Customer',
                'phone' => '9812345678',
                'password' => Hash::make('password'),
            ], $overrides),
        );

        $user->forceFill([
            'is_admin' => false,
            'email_verified_at' => now(),
        ])->save();

        return $user->fresh();
    }
}
