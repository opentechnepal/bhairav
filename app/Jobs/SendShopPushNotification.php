<?php

namespace App\Jobs;

use App\Services\FcmNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendShopPushNotification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, string>  $data
     */
    public function __construct(
        public int $shopId,
        public string $title,
        public string $body,
        public array $data = [],
        public string $audience = 'all_devices',
        public int $recentDays = 30,
    ) {}

    public function handle(FcmNotificationService $fcm): void
    {
        $sent = $fcm->sendToShopCustomers(
            $this->shopId,
            $this->title,
            $this->body,
            $this->data,
            $this->audience,
            $this->recentDays,
        );

        Log::info('Shop push notification job completed.', [
            'shop_id' => $this->shopId,
            'audience' => $this->audience,
            'recent_days' => $this->recentDays,
            'sent' => $sent,
        ]);
    }
}
