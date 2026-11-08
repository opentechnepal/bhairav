<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Services\OrderNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendOrderConfirmationEmail implements ShouldQueue
{
    public function __construct(protected OrderNotificationService $notifications) {}

    public function handle(OrderPlaced $event): void
    {
        $this->notifications->sendOrderPlaced($event->order);
    }
}
