<?php

namespace App\Mail;

use App\Mail\Concerns\RateLimitOutgoingMail;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountApprovalResult extends Mailable implements ShouldQueue
{
    use Queueable, RateLimitOutgoingMail, SerializesModels;

    public function __construct(
        public User $user,
        public string $status,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->status === User::APPROVAL_APPROVED
                ? 'Je account is goedgekeurd'
                : 'Je account is afgekeurd',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.account-approval-result',
        );
    }
}
