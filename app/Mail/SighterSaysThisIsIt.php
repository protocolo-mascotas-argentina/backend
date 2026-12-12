<?php

namespace App\Mail;

use App\Models\LostPet;
use App\Models\PetSightseeing;
use App\Models\SighterVerdict;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Urgent email to a lost pet's holder: the person who reported a sighting
 * says it is their pet. Never carries the sighter's contact details; the
 * family sees them on the site.
 */
class SighterSaysThisIsIt extends Mailable
{
    use Queueable, SerializesModels;

    public string $actionUrl;

    public function __construct(
        public LostPet $lostPet,
        public PetSightseeing $sighting,
        public SighterVerdict $verdict,
    ) {
        $this->actionUrl = route('pet.sightseeings.show', $sighting);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [
                new Address(config('mail.from.address'), config('mail.from.name')),
            ],
            subject: 'Urgente: alguien dice que vio a '.($this->lostPet->pet_name ?: 'tu mascota').' - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.sighter-says-this-is-it',
        );
    }
}
