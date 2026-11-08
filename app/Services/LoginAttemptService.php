<?php

namespace App\Services;

use App\Models\LoginAttempt;
use App\Support\EmailHasher;
use Illuminate\Http\Request;

class LoginAttemptService
{
    public function logFailedAttempt(Request $request, string $email): void
    {
        LoginAttempt::create([
            'ip' => $request->ip() ?? '0.0.0.0',
            'email_hash' => EmailHasher::hash($email),
            'attempted_at' => now(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
