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
        $shopName = config('app.name', 'Nepal Shop');

        return (new MailMessage)
            ->subject('Welcome to '.$shopName)
            ->view('mail.welcome', [
                'user' => $notifiable,
                'shopName' => $shopName,
                'primaryColor' => '#0d9488',
                'loginUrl' => url(route('login', [], false)),
            ]);
    }
}
