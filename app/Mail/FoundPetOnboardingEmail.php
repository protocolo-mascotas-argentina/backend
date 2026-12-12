<?php

namespace App\Mail;

use App\Models\FoundPet;
use App\Settings\CommunitySettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FoundPetOnboardingEmail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public FoundPet $post,
        public string $contactName,
        public string $petProfileUrl,
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [
                new Address(config('mail.from.address'), config('mail.from.name')),
            ],
            subject: 'Gracias por ayudar - Tu publicación de mascota encontrada ya está activa',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.found-pet-onboarding',
            with: [
                'telegramInviteUrl' => trim(app(CommunitySettings::class)->telegramInviteUrl),
                'whatsappGroupUrl' => trim(app(CommunitySettings::class)->whatsappGroupUrl),
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
