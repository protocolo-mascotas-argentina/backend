<?php

namespace App\Mail;

use App\Models\PetCredential;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Confirms an IDM is in force: freshly issued, renewed for another period, or
 * reissued after a correction.
 */
class CredentialIssuedEmail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public PetCredential $credential,
        public bool $renewal = false,
        public bool $reissue = false,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: $this->headline().' - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.credential.issued',
            with: [
                'credential' => $this->credential,
                'ownerName' => $this->credential->contact->firstname ?? 'familia',
                'headline' => $this->headline(),
                'intro' => $this->intro(),
                'actionUrl' => $this->credential->publicUrl(),
            ],
        );
    }

    private function headline(): string
    {
        return match (true) {
            $this->renewal => 'Renovamos el IDM de '.$this->credential->pet_name,
            $this->reissue => 'Reemitimos el IDM de '.$this->credential->pet_name,
            default => 'El IDM de '.$this->credential->pet_name.' ya está emitido',
        };
    }

    private function intro(): string
    {
        return match (true) {
            $this->renewal => 'Tu IDM sigue vigente: extendimos la validez y no tenés que hacer nada más.',
            $this->reissue => 'Aplicamos la corrección que pediste. La credencial anterior queda sin efecto y esta es la versión válida.',
            default => 'Ya está: la identificación de tu mascota está emitida y su ficha online.',
        };
    }
}
