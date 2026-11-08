<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

/**
 * Sends FCM push notifications via Firebase HTTP v1 API (Kreait SDK).
 */
class FcmNotificationService
{
    public function isConfigured(): bool
    {
        return $this->credentialsPath() !== null
            && class_exists(Factory::class);
    }

    /**
     * @param  array<string, string>  $data
     */
    public function sendToUser(User $user, string $title, string $body, array $data = []): void
    {
        $devices = $user->devices()->get();

        if ($devices->isEmpty()) {
            return;
        }

        $credentialsPath = $this->credentialsPath();

        if ($credentialsPath === null) {
            Log::info('FCM push skipped: Firebase credentials not configured.', [
                'user_id' => $user->id,
            ]);

            return;
        }

        try {
            $messaging = (new Factory)
                ->withServiceAccount($credentialsPath)
                ->createMessaging();

            foreach ($devices as $device) {
                $this->sendToToken($messaging, $device, $title, $body, $data);
            }
        } catch (\Throwable $exception) {
            Log::warning('FCM send failed: '.$exception->getMessage(), [
                'user_id' => $user->id,
            ]);
        }
    }

    /**
     * @param  array<string, string>  $data
     */
    public function sendToShopCustomers(
        int $shopId,
        string $title,
        string $body,
        array $data = [],
        string $audience = 'all_devices',
        int $recentDays = 30,
    ): int {
        $users = $this->shopAudienceQuery($shopId, $audience, $recentDays)->get();

        return $this->sendToUsers($users, $title, $body, $data);
    }

    public function estimateShopAudienceCount(
        int $shopId,
        string $audience = 'all_devices',
        int $recentDays = 30,
    ): int {
        return $this->shopAudienceQuery($shopId, $audience, $recentDays)->count();
    }

    /**
     * @param  Collection<int, User>  $users
     * @param  array<string, string>  $data
     */
    public function sendToUsers(Collection $users, string $title, string $body, array $data = []): int
    {
        if ($users->isEmpty()) {
            return 0;
        }

        $credentialsPath = $this->credentialsPath();

        if ($credentialsPath === null) {
            Log::info('FCM shop broadcast skipped: Firebase credentials not configured.', [
                'recipient_users' => $users->count(),
            ]);

            return 0;
        }

        $sent = 0;
        $failed = 0;

        try {
            $messaging = (new Factory)
                ->withServiceAccount($credentialsPath)
                ->createMessaging();

            $users->chunk(50)->each(function (Collection $chunk) use ($messaging, $title, $body, $data, &$sent, &$failed): void {
                $chunk->load('devices');

                foreach ($chunk as $user) {
                    foreach ($user->devices as $device) {
                        if ($this->sendToToken($messaging, $device, $title, $body, $data)) {
                            $sent++;
                        } else {
                            $failed++;
                        }
                    }
                }
            });
        } catch (\Throwable $exception) {
            Log::warning('FCM shop broadcast failed: '.$exception->getMessage(), [
                'recipient_users' => $users->count(),
            ]);
        }

        Log::info('FCM shop broadcast finished.', [
            'recipient_users' => $users->count(),
            'sent' => $sent,
            'failed' => $failed,
        ]);

        return $sent;
    }

    protected function shopAudienceQuery(int $shopId, string $audience, int $recentDays): Builder
    {
        $query = User::query()
            ->whereHas('devices')
            ->whereHas('orders', fn (Builder $orderQuery) => $orderQuery->where('shop_id', $shopId));

        if ($audience === 'recent_customers') {
            $query->whereHas(
                'orders',
                fn (Builder $orderQuery) => $orderQuery
                    ->where('shop_id', $shopId)
                    ->where('created_at', '>=', now()->subDays(max(1, $recentDays))),
            );
        }

        return $query->distinct();
    }

    /**
     * @param  array<string, string>  $data
     */
    protected function sendToToken(
        Messaging $messaging,
        UserDevice $device,
        string $title,
        string $body,
        array $data,
    ): bool {
        try {
            $message = CloudMessage::withTarget('token', $device->fcm_token)
                ->withNotification(Notification::create($title, $body))
                ->withData($data);

            $messaging->send($message);

            return true;
        } catch (NotFound $exception) {
            $device->delete();
            Log::info('Removed invalid FCM token.', ['device_id' => $device->id]);
        } catch (\Throwable $exception) {
            if ($this->isNotFoundError($exception)) {
                $device->delete();
                Log::info('Removed invalid FCM token.', ['device_id' => $device->id]);

                return false;
            }

            Log::warning('FCM token send failed: '.$exception->getMessage(), [
                'device_id' => $device->id,
            ]);
        }

        return false;
    }

    protected function isNotFoundError(\Throwable $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'not found')
            || str_contains($message, '404')
            || str_contains($message, 'unregistered')
            || str_contains($message, 'invalid registration');
    }

    protected function credentialsPath(): ?string
    {
        $credentials = config('firebase.credentials');

        if (! $credentials) {
            return null;
        }

        $path = str_starts_with($credentials, '/')
            ? $credentials
            : base_path($credentials);

        return is_file($path) ? $path : null;
    }
}
