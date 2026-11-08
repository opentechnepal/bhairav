<?php

namespace App\Services;

use Illuminate\Support\Facades\Hash;

class OtpService
{
    public function generate(): string
    {
        return (string) random_int(100000, 999999);
    }

    public function hash(string $otp): string
    {
        return Hash::make($otp);
    }

    public function verify(string $otp, string $hash): bool
    {
        return Hash::check($otp, $hash);
    }
}
