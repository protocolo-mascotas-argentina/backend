<?php

namespace App\Mail;

use App\Models\PetSightseeing;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells whoever reported a quick sighting that a lost pet looking like the
 * animal they saw turned up. Points to their follow-up page; no contact data.
 */
class SighterNewMatch extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public PetSightseeing $sighting,
        public string $actionUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [
                new Address(config('mail.from.address'), config('mail.from.name')),
            ],
            subject: 'Una mascota perdida se parece a la que viste - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.sighter-new-match',
        );
    }
}
