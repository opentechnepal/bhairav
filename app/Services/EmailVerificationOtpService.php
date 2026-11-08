<?php

namespace App\Services;

use App\Mail\EmailVerificationOtpMail;
use App\Models\EmailVerificationOtp;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class EmailVerificationOtpService
{
    public function __construct(
        protected OtpService $otp,
    ) {}

    public function send(User $user): void
    {
        if ($user->hasVerifiedEmail()) {
            return;
        }

        $this->ensureResendNotRateLimited($user);

        $plainOtp = $this->otp->generate();

        EmailVerificationOtp::where('user_id', $user->id)->delete();

        EmailVerificationOtp::create([
            'user_id' => $user->id,
            'otp_hash' => $this->otp->hash($plainOtp),
            'expires_at' => now()->addMinutes(15),
            'created_at' => now(),
        ]);

        Mail::to($user)->send(new EmailVerificationOtpMail($plainOtp, $user));

        RateLimiter::hit($this->resendRateLimitKey($user), 3600);
    }

    public function verify(User $user, string $code): void
    {
        if ($user->hasVerifiedEmail()) {
            return;
        }

        $this->ensureVerifyNotRateLimited($user);

        $record = EmailVerificationOtp::where('user_id', $user->id)
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $record || ! $this->otp->verify($code, $record->otp_hash)) {
            RateLimiter::hit($this->verifyRateLimitKey($user), 900);

            throw ValidationException::withMessages([
                'code' => ['The verification code is invalid or has expired.'],
            ]);
        }

        RateLimiter::clear($this->verifyRateLimitKey($user));

        $user->markEmailAsVerified();

        EmailVerificationOtp::where('user_id', $user->id)->delete();
    }

    protected function ensureVerifyNotRateLimited(User $user): void
    {
        if (RateLimiter::tooManyAttempts($this->verifyRateLimitKey($user), 5)) {
            $seconds = RateLimiter::availableIn($this->verifyRateLimitKey($user));

            throw ValidationException::withMessages([
                'code' => ["Too many verification attempts. Please try again in {$seconds} seconds."],
            ]);
        }
    }

    protected function ensureResendNotRateLimited(User $user): void
    {
        if (RateLimiter::tooManyAttempts($this->resendRateLimitKey($user), 3)) {
            $seconds = RateLimiter::availableIn($this->resendRateLimitKey($user));

            throw ValidationException::withMessages([
                'email' => ["Too many verification emails sent. Please try again in {$seconds} seconds."],
            ]);
        }
    }

    protected function verifyRateLimitKey(User $user): string
    {
        return 'email-verify:'.$user->id;
    }

    protected function resendRateLimitKey(User $user): string
    {
        return 'email-verify-resend:'.$user->id;
    }
}
