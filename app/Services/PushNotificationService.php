<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

/**
 * Sends FCM data messages to registered user devices. No-ops when Firebase is not configured.
 */
class PushNotificationService
{
    public function isConfigured(): bool
    {
        return $this->credentialsPath() !== null
            && class_exists(Factory::class);
    }

    public function sendOrderStatusUpdate(Order $order): void
    {
        $user = $order->user;

        if (! $user) {
            return;
        }

        $this->sendToUser($user, [
            'type' => 'order_status',
            'order_uuid' => $order->uuid,
            'status' => $order->status->value,
            'order_number' => $order->order_number,
        ], 'Order '.$order->order_number, 'Status: '.$order->status->value);
    }

    /**
     * @param  array<string, string>  $data
     */
    public function sendToUser(User $user, array $data, string $title, string $body): void
    {
        $tokens = $user->devices()->pluck('fcm_token')->all();

        if ($tokens === []) {
            return;
        }

        $credentialsPath = $this->credentialsPath();

        if ($credentialsPath === null) {
            Log::info('FCM push skipped: Firebase credentials not configured or file missing.', [
                'user_id' => $user->id,
                'device_count' => count($tokens),
            ]);

            return;
        }

        try {
            $messaging = (new Factory)
                ->withServiceAccount($credentialsPath)
                ->createMessaging();

            $message = CloudMessage::new()
                ->withNotification(Notification::create($title, $body))
                ->withData($data);

            $messaging->sendMulticast($message, $tokens);
        } catch (\Throwable $exception) {
            Log::warning('FCM send failed: '.$exception->getMessage());
        }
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
