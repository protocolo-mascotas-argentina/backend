<?php

namespace App\Mail;

use App\Models\FoundPet;
use App\Models\LostPet;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent once to holders of posts that kept their contact for the team only:
 * from now on a confirmed match sees it too.
 */
class ContactUnlockNotice extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public LostPet|FoundPet $post) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [new Address(config('mail.from.address'), config('mail.from.name'))],
            subject: 'Tus datos de contacto y las coincidencias - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contact-unlock.notice',
            with: [
                'user' => $this->post->user,
                'petName' => $this->post->petable?->name ?: 'tu mascota',
                'actionUrl' => route('pet.profile', $this->post->petable).'#contacto',
            ],
        );
    }
}
