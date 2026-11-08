<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Notifications\OrderCancelledNotification;
use App\Notifications\OrderCodConfirmedNotification;
use App\Notifications\OrderCollectedNotification;
use App\Notifications\OrderDeliveredNotification;
use App\Notifications\OrderPaidNotification;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\OrderProcessingNotification;
use App\Notifications\OrderRefundedNotification;
use App\Notifications\OrderShippedNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Throwable;

class OrderNotificationService
{
    public function sendOrderPlaced(Order $order): void
    {
        $this->notify($order, new OrderPlacedNotification($order->loadMissing(['items', 'shop'])));
    }

    public function sendOrderPaid(Order $order): void
    {
        $this->notify($order, new OrderPaidNotification($order->loadMissing(['items', 'shop'])));
    }

    public function sendCodConfirmed(Order $order): void
    {
        $this->notify($order, new OrderCodConfirmedNotification($order->loadMissing(['items', 'shop'])));
    }

    public function sendOrderShipped(Order $order): void
    {
        $this->notify($order, new OrderShippedNotification($order->loadMissing(['items', 'shop'])));
    }

    public function sendOrderDelivered(Order $order): void
    {
        $this->notify($order, new OrderDeliveredNotification($order->loadMissing(['items', 'shop'])));
    }

    public function sendOrderCancelled(Order $order): void
    {
        $this->notify($order, new OrderCancelledNotification($order->loadMissing(['items', 'shop'])));
    }

    public function sendOrderProcessing(Order $order): void
    {
        $this->notify($order, new OrderProcessingNotification($order->loadMissing(['items', 'shop'])));
    }

    public function sendOrderCollected(Order $order): void
    {
        $this->notify($order, new OrderCollectedNotification($order->loadMissing(['items', 'shop'])));
    }

    public function sendOrderRefunded(Order $order): void
    {
        $this->notify($order, new OrderRefundedNotification($order->loadMissing(['items', 'shop'])));
    }

    public function sendForStatus(Order $order, OrderStatus $status): void
    {
        match ($status) {
            OrderStatus::Confirmed => $this->sendCodConfirmed($order),
            OrderStatus::Processing => $this->sendOrderProcessing($order),
            OrderStatus::Shipped => $this->sendOrderShipped($order),
            OrderStatus::Delivered => $this->sendOrderDelivered($order),
            OrderStatus::Cancelled => $this->sendOrderCancelled($order),
            OrderStatus::Refunded => $this->sendOrderRefunded($order),
            default => null,
        };

        if ($order->payment_status?->value === 'paid' && $status === OrderStatus::Confirmed) {
            $this->sendOrderPaid($order);
        }
    }

    protected function notify(Order $order, Notification $notification): void
    {
        $email = $order->customer_email ?: $order->user?->email;

        if (! filled($email)) {
            return;
        }

        try {
            NotificationFacade::route('mail', $email)->notify($notification);
        } catch (Throwable $exception) {
            // Mail must never roll back a successful checkout (e.g. Mailtrap rate limits).
            Log::warning('Order notification email failed', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'email' => $email,
                'notification' => $notification::class,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
