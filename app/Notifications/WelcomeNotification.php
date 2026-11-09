<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeNotification extends Notification
{
    use Queueable;

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $shopName = config('app.name', 'Bhairav Pet Products');

        return (new MailMessage)
            ->subject('Welcome to '.$shopName)
            ->view('mail.welcome', [
                'user' => $notifiable,
                'shopName' => $shopName,
                'primaryColor' => '#C8102E',
                'loginUrl' => url(route('login', [], false)),
            ]);
    }
}
