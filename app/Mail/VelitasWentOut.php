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
 * Sent to the holder of a lost post that bought email notifications when its
 * last velita burns out, inviting them to light a new one.
 */
class VelitasWentOut extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public LostPet $post) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [new Address(config('mail.from.address'), config('mail.from.name'))],
            subject: 'Se apagaron las velitas de '.$this->petName().' - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.velitas.went-out',
            with: [
                'user' => $this->post->user,
                'petName' => $this->petName(),
                'actionUrl' => route('pet.profile', $this->post->petable).'#velitas',
            ],
        );
    }

    private function petName(): string
    {
        return trim((string) $this->post->pet_name) ?: 'tu mascota';
    }
}
