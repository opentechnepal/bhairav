<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ForgotPasswordRequest;
use App\Http\Requests\Api\GoogleAuthRequest;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Requests\Api\ResetPasswordRequest;
use App\Http\Requests\Api\VerifyEmailOtpRequest;
use App\Http\Requests\Api\VerifyPasswordOtpRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\AuthTokenService;
use App\Services\CartService;
use App\Services\EmailVerificationOtpService;
use App\Services\LoginAttemptService;
use App\Services\PasswordResetOtpService;
use App\Services\SocialAuthService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class AuthController extends Controller
{
    public function __construct(
        protected SocialAuthService $socialAuth,
        protected AuthTokenService $authTokens,
        protected LoginAttemptService $loginAttempts,
        protected PasswordResetOtpService $passwordResetOtp,
        protected EmailVerificationOtpService $emailVerificationOtp,
        protected CartService $cartService,
    ) {}

    public function register(RegisterRequest $request)
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
        ]);

        $this->emailVerificationOtp->send($user);

        event(new Registered($user));

        $this->cartService->mergeGuestCart($user, $this->guestCartSessionId($request));

        return ApiResponse::success(
            $this->authTokens->issue($user, singleSession: true),
            [],
            201,
        );
    }

    public function login(LoginRequest $request)
    {
        $validated = $request->validated();

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            $this->loginAttempts->logFailedAttempt($request, $validated['email']);

            return ApiResponse::error(
                ['credentials' => ['Invalid credentials']],
                'Invalid credentials',
                401,
            );
        }

        if ($user->isBanned()) {
            return ApiResponse::accountDisabled();
        }

        $this->cartService->mergeGuestCart($user, $this->guestCartSessionId($request));

        return ApiResponse::success($this->authTokens->issue($user, singleSession: true));
    }

    public function google(GoogleAuthRequest $request)
    {
        $validated = $request->validated();

        try {
            $googleUser = $this->socialAuth->verifyIdToken($validated['id_token']);
            $user = $this->socialAuth->findOrCreateFromGoogle($googleUser);

            if ($user->isBanned()) {
                return ApiResponse::accountDisabled();
            }
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'id_token' => [$exception->getMessage()],
            ]);
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages([
                'email' => [$exception->getMessage()],
            ]);
        }

        $this->cartService->mergeGuestCart($user, $this->guestCartSessionId($request));

        return ApiResponse::success($this->authTokens->issue($user, singleSession: true));
    }

    public function me(Request $request)
    {
        return ApiResponse::success(new UserResource($request->user()));
    }

    public function forgotPassword(ForgotPasswordRequest $request)
    {
        $this->passwordResetOtp->sendOtp($request->validated('email'));

        return ApiResponse::success([
            'message' => 'If an account exists for that email, a reset code has been sent.',
        ]);
    }

    public function verifyOtp(VerifyPasswordOtpRequest $request)
    {
        $validated = $request->validated();

        $resetToken = $this->passwordResetOtp->verifyOtp(
            $validated['email'],
            $validated['code'],
        );

        return ApiResponse::success([
            'reset_token' => $resetToken,
            'expires_in_minutes' => 10,
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request)
    {
        $validated = $request->validated();

        $this->passwordResetOtp->resetPassword(
            $validated['reset_token'],
            $validated['password'],
        );

        return ApiResponse::success([
            'message' => 'Your password has been reset.',
        ]);
    }

    public function verifyEmail(VerifyEmailOtpRequest $request)
    {
        $this->emailVerificationOtp->verify(
            $request->user(),
            $request->validated('code'),
        );

        return ApiResponse::success([
            'message' => 'Email verified successfully.',
            'user' => new UserResource($request->user()->fresh()),
        ]);
    }

    public function resendVerification(Request $request)
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return ApiResponse::success(['message' => 'Email is already verified.']);
        }

        $this->emailVerificationOtp->send($user);

        return ApiResponse::success(['message' => 'Verification code sent.']);
    }

    public function refresh(Request $request)
    {
        $user = $request->user();
        $currentToken = $user->currentAccessToken();

        return ApiResponse::success(
            $this->authTokens->refresh($user, $currentToken),
        );
    }

    public function logout(Request $request)
    {
        $this->removeDeviceToken($request);

        $request->user()->currentAccessToken()->delete();

        return ApiResponse::success(['message' => 'Logged out']);
    }

    public function logoutAll(Request $request)
    {
        $this->removeDeviceToken($request);

        $request->user()->tokens()->delete();

        return ApiResponse::success(['message' => 'All sessions revoked.']);
    }

    protected function removeDeviceToken(Request $request): void
    {
        if (! $request->filled('fcm_token')) {
            return;
        }

        UserDevice::query()
            ->where('fcm_token', $request->input('fcm_token'))
            ->where('user_id', $request->user()->id)
            ->delete();
    }

    protected function guestCartSessionId(Request $request): ?string
    {
        $deviceId = $request->header('X-Device-Id') ?? $request->header('device_id');

        return $deviceId
            ? $this->cartService->normalizeGuestSessionId($deviceId)
            : null;
    }
}
