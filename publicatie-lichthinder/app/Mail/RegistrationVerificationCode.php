<?php

namespace App\Mail;

use App\Mail\Concerns\RateLimitOutgoingMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationVerificationCode extends Mailable implements ShouldQueue
{
    use Queueable, RateLimitOutgoingMail, SerializesModels;

    public function __construct(
        public string $firstName,
        public string $code,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Bevestig je e-mailadres',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.registration-verification-code',
        );
    }
}
