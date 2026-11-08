<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Services\AdminPanelNotificationService;

class NotifyShopStaffOnOrderPlaced
{
    public function __construct(protected AdminPanelNotificationService $notifications) {}

    public function handle(OrderPlaced $event): void
    {
        $this->notifications->notifyNewOrder($event->order);
    }
}
