<?php

namespace App\Mail;

use App\Models\Pet;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent days after a reunion, never during it: the signed link carries the
 * family straight to a prefilled IDM form for the pet that just came home.
 */
class CredentialInviteEmail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Pet $pet,
        public string $signedUrl,
        public string $ownerName = 'familia',
        public ?string $photoUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: $this->pet->name.' ya está en casa. Dejale su identificación - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.credential.invite',
            with: [
                'pet' => $this->pet,
                'petName' => $this->pet->name,
                'ownerName' => $this->ownerName,
                'actionUrl' => $this->signedUrl,
                'photoUrl' => $this->photoUrl,
                'landingUrl' => route('credential.landing'),
                'linkDays' => (int) config('biz.credential.signed_invite_days', 14),
            ],
        );
    }
}
