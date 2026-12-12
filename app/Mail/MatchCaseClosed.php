<?php

namespace App\Mail;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\MatchCaseParticipant;
use App\Utils\Enums\MatchCaseState;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Closing word on a coincidence.
 *
 * Whatever the outcome, the family hears it from us and not from a case page
 * that stopped answering: their personal link dies with the case, so this mail
 * points at their own post instead.
 */
class MatchCaseClosed extends Mailable
{
    use Queueable, SerializesModels;

    public bool $reunited;

    public string $actionUrl;

    public bool $personalLink = false;

    public function __construct(
        public MatchCase $matchCase,
        public MatchCaseParticipant $participant,
    ) {
        $this->reunited = $matchCase->state === MatchCaseState::ClosedReunited;
        $this->actionUrl = $this->postUrl($participant->post());
    }

    public function envelope(): Envelope
    {
        $subject = $this->reunited
            ? "[{$this->matchCase->reference()}] ¡Confirmamos el reencuentro! - Misión Mascota"
            : "[{$this->matchCase->reference()}] Cerramos esta coincidencia, la búsqueda sigue - Misión Mascota";

        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [
                new Address(config('mail.from.address'), config('mail.from.name')),
            ],
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.match-case.closed',
        );
    }

    private function postUrl(LostPet|FoundPet|null $post): string
    {
        $pet = $post?->petable;

        return $pet === null ? url('/') : route('pet.profile', $pet);
    }
}
