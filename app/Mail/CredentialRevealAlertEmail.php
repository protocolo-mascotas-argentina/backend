<?php

namespace App\Mail;

use App\Models\PetCredential;
use App\Models\PetCredentialReveal;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the family that someone reached their pet's document: either asked for
 * their contact details, or left a message on a card set to "apagada".
 */
class CredentialRevealAlertEmail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public PetCredential $credential,
        public PetCredentialReveal $reveal,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->reveal->kind === PetCredentialReveal::KIND_MESSAGE
            ? 'Te dejaron un mensaje en el IDM de '.$this->credential->pet_name
            : 'Alguien pidió tu contacto desde el IDM de '.$this->credential->pet_name;

        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: $subject.' - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.credential.reveal-alert',
            with: [
                'credential' => $this->credential,
                'reveal' => $this->reveal,
                'ownerName' => $this->credential->contact->firstname ?? 'familia',
                'isMessage' => $this->reveal->kind === PetCredentialReveal::KIND_MESSAGE,
                'actionUrl' => $this->credential->publicUrl(),
            ],
        );
    }
}
