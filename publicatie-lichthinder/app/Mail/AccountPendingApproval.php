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
use Illuminate\Support\Facades\URL;

class AccountPendingApproval extends Mailable implements ShouldQueue
{
    use Queueable, RateLimitOutgoingMail, SerializesModels;

    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nieuw account wacht op goedkeuring',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.account-pending-approval',
            with: [
                'approveUrl' => $this->approvalUrl(User::APPROVAL_APPROVED),
                'rejectUrl' => $this->approvalUrl(User::APPROVAL_REJECTED),
            ],
        );
    }

    private function approvalUrl(string $status): string
    {
        return URL::temporarySignedRoute(
            'admin.users.approval.confirm',
            now()->addDays(7),
            ['user' => $this->user->id, 'status' => $status],
        );
    }
}
