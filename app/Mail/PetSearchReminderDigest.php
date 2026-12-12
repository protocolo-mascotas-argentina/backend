<?php

namespace App\Mail;

use App\Services\Sponsors\SponsorPlacementView;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class PetSearchReminderDigest extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, array<string, mixed>>  $posts
     */
    public function __construct(
        public string $contactName,
        public Collection $posts,
        public ?SponsorPlacementView $sponsor = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [
                new Address(config('mail.from.address'), config('mail.from.name')),
            ],
            subject: $this->reminderSubject(),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.pet-search-reminder-digest',
        );
    }

    public function attachments(): array
    {
        return [];
    }

    protected function reminderSubject(): string
    {
        if ($this->posts->count() === 1) {
            $post = $this->posts->first();

            if (($post['type'] ?? null) === 'lost') {
                return 'Seguimos buscando a '.($post['pet_name'] ?? 'tu mascota');
            }

            return 'Seguimos buscando a su familia';
        }

        return 'Seguimos acompañando la búsqueda de tus publicaciones';
    }
}
