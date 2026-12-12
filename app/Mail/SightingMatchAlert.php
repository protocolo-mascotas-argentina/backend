<?php

namespace App\Mail;

use App\Models\LostPet;
use App\Models\PetSightseeing;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Urgent email to a lost pet's owner listing one or more fresh sightings of an
 * animal that looks like theirs.
 */
class SightingMatchAlert extends Mailable
{
    use Queueable, SerializesModels;

    public string $actionUrl;

    /**
     * @param  Collection<int, PetSightseeing>  $sightings
     */
    public function __construct(
        public LostPet $lostPet,
        public Collection $sightings,
    ) {
        $this->actionUrl = $sightings->count() === 1
            ? route('pet.sightseeings.show', $sightings->first()->id)
            : route('pet.profile', ['pet' => $lostPet->petable_id]).'#avistajes-posibles';
    }

    public function envelope(): Envelope
    {
        $subject = $this->sightings->count() === 1
            ? 'Urgente: vieron una mascota parecida a '.($this->lostPet->pet_name ?: 'la tuya')
            : "Urgente: {$this->sightings->count()} avistajes de mascotas parecidas a ".($this->lostPet->pet_name ?: 'la tuya');

        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [
                new Address(config('mail.from.address'), config('mail.from.name')),
            ],
            subject: $subject.' - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.sighting-match-alert',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
