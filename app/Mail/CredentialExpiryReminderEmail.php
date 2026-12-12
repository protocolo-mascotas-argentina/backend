<?php

namespace App\Mail;

use App\Models\PetCredential;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CredentialExpiryReminderEmail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  int  $daysLeft  Negative once the card is already past its date.
     */
    public function __construct(
        public PetCredential $credential,
        public int $daysLeft,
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
            view: 'emails.credential.expiry-reminder',
            with: [
                'credential' => $this->credential,
                'ownerName' => $this->credential->contact->firstname ?? 'familia',
                'headline' => $this->headline(),
                'intro' => $this->intro(),
                'graceDays' => PetCredential::GRACE_DAYS,
                'actionUrl' => route('credential.renew.show', ['petCredential' => $this->credential->token]),
            ],
        );
    }

    private function headline(): string
    {
        return $this->daysLeft >= 0
            ? "El IDM de {$this->credential->pet_name} vence en {$this->daysLeft} días"
            : "El IDM de {$this->credential->pet_name} venció";
    }

    private function intro(): string
    {
        return $this->daysLeft >= 0
            ? 'Renovalo para que la ficha y el QR sigan funcionando sin interrupción.'
            : 'La ficha entró en período de gracia: sigue online marcada como vencida, y podés renovarla sin perder nada.';
    }
}
