<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Services\FcmNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendOrderPushNotification implements ShouldQueue
{
    public function __construct(protected FcmNotificationService $fcm) {}

    public function handle(OrderPlaced $event): void
    {
        $order = $event->order;
        $user = $order->user;

        if (! $user) {
            return;
        }

        $this->fcm->sendToUser(
            $user,
            'Order '.$order->order_number,
            'Your order has been placed successfully.',
            [
                'type' => 'order_placed',
                'order_number' => $order->order_number,
                'order_uuid' => $order->uuid,
                'status' => $order->status->value,
            ],
        );
    }
}
