<?php

namespace App\Mail;

use App\Models\Meetup;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MeetupUpdated extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  list<string>  $changedFields
     */
    public function __construct(public Meetup $meetup, public User $user, public array $changedFields) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: "Cambios en la charla \"{$this->meetup->title}\" - Misión Mascota",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.meetups.updated',
            with: [
                'actionUrl' => route('meetups.show', $this->meetup),
                'changedLabels' => $this->changedLabels(),
            ],
        );
    }

    /**
     * @return list<string>
     */
    private function changedLabels(): array
    {
        $labels = [
            'starts_at' => 'fecha y horario',
            'duration_minutes' => 'duración',
            'modality' => 'modalidad',
            'venue_name' => 'lugar',
            'address' => 'lugar',
            'city' => 'lugar',
            'province' => 'lugar',
            'maps_url' => 'lugar',
            'virtual_url' => 'link de la llamada',
        ];

        return array_values(array_unique(array_map(fn (string $field): string => $labels[$field] ?? $field, $this->changedFields)));
    }
}
