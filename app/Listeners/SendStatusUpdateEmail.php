<?php

namespace App\Listeners;

use App\Events\OrderStatusUpdated;
use App\Services\OrderNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendStatusUpdateEmail implements ShouldQueue
{
    public function __construct(protected OrderNotificationService $notifications) {}

    public function handle(OrderStatusUpdated $event): void
    {
        $this->notifications->sendForStatus($event->order, $event->order->status);
    }
}
