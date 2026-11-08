<?php

namespace App\Listeners;

use App\Enums\OrderStatus;
use App\Events\OrderStatusUpdated;
use App\Services\AdminPanelNotificationService;

class NotifyShopStaffOnOrderStatusUpdated
{
    public function __construct(protected AdminPanelNotificationService $notifications) {}

    public function handle(OrderStatusUpdated $event): void
    {
        if (! $this->notifications->shouldNotifyStatusChange(
            $event->order,
            $event->previousStatus,
            $event->note,
            $event->changedBy,
        )) {
            return;
        }

        if ($event->order->status === OrderStatus::Cancelled) {
            $this->notifications->notifyOrderCancelled($event->order, $event->note);

            return;
        }

        if ($event->note === 'Payment received') {
            $this->notifications->notifyPaymentReceived($event->order);
        }
    }
}
