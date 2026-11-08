<?php

namespace App\Listeners;

use App\Events\OrderStatusUpdated;
use App\Services\FcmNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendStatusPushNotification implements ShouldQueue
{
    public function __construct(protected FcmNotificationService $fcm) {}

    public function handle(OrderStatusUpdated $event): void
    {
        $order = $event->order;
        $user = $order->user;

        if (! $user) {
            return;
        }

        $this->fcm->sendToUser(
            $user,
            'Order '.$order->order_number,
            'Status updated: '.$order->status->customerLabel(),
            [
                'type' => 'order_status',
                'order_number' => $order->order_number,
                'order_uuid' => $order->uuid,
                'status' => $order->status->value,
            ],
        );
    }
}
