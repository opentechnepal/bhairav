<?php

namespace App\Services;

use App\Mail\PasswordResetOtpMail;
use App\Models\PasswordResetOtp;
use App\Models\PasswordResetSession;
use App\Models\User;
use App\Support\EmailHasher;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetOtpService
{
    public function __construct(
        protected OtpService $otp,
    ) {}

    public function sendOtp(string $email): void
    {
        $this->ensureNotRateLimited($email);

        $user = User::where('email', $email)->first();

        if (! $user) {
            RateLimiter::hit($this->rateLimitKey($email), 3600);

            return;
        }

        $this->createOtpForUser($user, $email);
    }

    protected function createOtpForUser(User $user, string $email): void
    {

        $plainOtp = $this->otp->generate();
        $emailHash = EmailHasher::hash($email);

        PasswordResetOtp::where('email_hash', $emailHash)->delete();

        PasswordResetOtp::create([
            'email_hash' => $emailHash,
            'otp_hash' => $this->otp->hash($plainOtp),
            'expires_at' => now()->addMinutes(15),
            'created_at' => now(),
        ]);

        Mail::to($user)->send(new PasswordResetOtpMail($plainOtp, $user));

        RateLimiter::hit($this->rateLimitKey($email), 3600);
    }

    public function verifyOtp(string $email, string $code): string
    {
        $user = User::where('email', $email)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'code' => ['The verification code is invalid or has expired.'],
            ]);
        }

        $emailHash = EmailHasher::hash($email);

        $record = PasswordResetOtp::where('email_hash', $emailHash)
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $record || ! $this->otp->verify($code, $record->otp_hash)) {
            throw ValidationException::withMessages([
                'code' => ['The verification code is invalid or has expired.'],
            ]);
        }

        PasswordResetOtp::where('email_hash', $emailHash)->delete();

        $resetToken = (string) Str::uuid();

        PasswordResetSession::where('email_hash', $emailHash)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        PasswordResetSession::create([
            'user_id' => $user->id,
            'email_hash' => $emailHash,
            'reset_token' => $resetToken,
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
        ]);

        return $resetToken;
    }

    public function resetPassword(string $resetToken, string $password): void
    {
        $session = PasswordResetSession::where('reset_token', $resetToken)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $session) {
            throw ValidationException::withMessages([
                'reset_token' => ['The reset token is invalid or has expired.'],
            ]);
        }

        $user = User::find($session->user_id);

        if (! $user) {
            throw ValidationException::withMessages([
                'reset_token' => ['The reset token is invalid or has expired.'],
            ]);
        }

        $user->forceFill(['password' => $password])->save();

        $session->update(['used_at' => now()]);
    }

    protected function ensureNotRateLimited(string $email): void
    {
        if (RateLimiter::tooManyAttempts($this->rateLimitKey($email), 3)) {
            $seconds = RateLimiter::availableIn($this->rateLimitKey($email));

            throw ValidationException::withMessages([
                'email' => ["Too many reset requests. Please try again in {$seconds} seconds."],
            ]);
        }
    }

    protected function rateLimitKey(string $email): string
    {
        return 'password-reset:'.EmailHasher::hash($email);
    }
}
