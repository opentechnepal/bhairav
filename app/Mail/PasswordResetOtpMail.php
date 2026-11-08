<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordResetOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $otp,
        public User $user,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your password reset code — '.config('app.name', 'Nepal Shop'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.password-reset-otp',
            with: [
                'otp' => $this->otp,
                'user' => $this->user,
                'shopName' => config('app.name', 'Nepal Shop'),
                'primaryColor' => '#0d9488',
            ],
        );
    }
}
