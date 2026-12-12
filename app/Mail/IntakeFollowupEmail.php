<?php

namespace App\Mail;

use App\Enums\UserIntent;
use App\Models\UserIntake;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent by hand from the admin intake page to someone who said they lost or
 * found a pet but never posted it: publishing is free and we can help.
 */
class IntakeFollowupEmail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public UserIntake $intake) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [
                new Address(config('mail.from.address'), config('mail.from.name')),
            ],
            to: [$this->intake->user->email],
            subject: $this->intake->hasIntent(UserIntent::LostPet)
                ? '¿Seguís buscando a tu mascota? Publicar es gratis'
                : '¿Todavía tenés a la mascota que encontraste? Publicar es gratis',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.intake-followup',
            with: [
                'user' => $this->intake->user,
                'lost' => $this->intake->hasIntent(UserIntent::LostPet),
                'found' => $this->intake->hasIntent(UserIntent::FoundPet),
            ],
        );
    }
}
