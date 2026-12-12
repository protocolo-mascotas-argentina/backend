<?php

namespace App\Mail;

use App\Enums\ReputationAction;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells a person their account is now restricted, what that means and how to
 * ask for a review. The reasons themselves are only on the site.
 */
class ReputationRestrictedNotice extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [new Address(config('mail.from.address'), config('mail.from.name'))],
            subject: 'Tu cuenta tiene restricciones - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reputation.restricted',
            with: [
                'user' => $this->user,
                'actionUrl' => route('reputation.show'),
                'restrictions' => array_map(fn (ReputationAction $action): string => $action->label(), ReputationAction::cases()),
            ],
        );
    }
}
