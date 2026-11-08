<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\OrderMailPresenter;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderCodConfirmedNotification extends Notification
{
    use Queueable;

    public function __construct(public Order $order) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $presenter = new OrderMailPresenter($this->order);

        return (new MailMessage)
            ->subject('COD order confirmed — '.$this->order->order_number)
            ->view('mail.order.cod-confirmed', $presenter->sharedViewData());
    }
}
