<?php

namespace App\Listeners;

use App\Notifications\WelcomeNotification;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendWelcomeNotification implements ShouldQueue
{
    /** Delay welcome mail so verification OTP/link is not rate-limited by SMTP providers. */
    public int $delay = 5;

    public function handle(Registered $event): void
    {
        $event->user->notify(new WelcomeNotification);
    }
}
