<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailVerificationOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $otp,
        public User $user,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Verify your email — '.config('app.name', 'Bhairav Pet Products'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.email-verification-otp',
            with: [
                'otp' => $this->otp,
                'user' => $this->user,
                'shopName' => config('app.name', 'Bhairav Pet Products'),
                'primaryColor' => '#C8102E',
            ],
        );
    }
}
