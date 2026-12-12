<?php

namespace App\Mail;

use App\Models\LostPet;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent once, at launch, to holders of active lost posts that bought email
 * notifications: they can now light velitas for their pet.
 */
class VelitasLaunchNotice extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public LostPet $post, public string $actionUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [new Address(config('mail.from.address'), config('mail.from.name'))],
            subject: 'Encendé una velita por '.$this->petName().' - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.velitas.launch',
            with: [
                'user' => $this->post->user,
                'petName' => $this->petName(),
                'actionUrl' => $this->actionUrl,
            ],
        );
    }

    private function petName(): string
    {
        return trim((string) $this->post->pet_name) ?: 'tu mascota';
    }
}
