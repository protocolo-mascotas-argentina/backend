<?php

namespace App\Mail;

use App\Models\Meetup;
use App\Models\User;
use App\Services\Meetups\MeetupCalendar;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent right after someone signs up: carries the WhatsApp group link, which
 * is where the rest of the conversation about the charla happens.
 */
class MeetupRsvpConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Meetup $meetup, public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: "Te anotaste a la charla \"{$this->meetup->title}\" - Misión Mascota",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.meetups.rsvp-confirmed',
            with: [
                'actionUrl' => route('meetups.show', $this->meetup),
                'googleCalendarUrl' => app(MeetupCalendar::class)->googleUrl($this->meetup),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $calendar = app(MeetupCalendar::class);

        return [
            Attachment::fromData(fn (): string => $calendar->ics($this->meetup), $calendar->filename($this->meetup))
                ->withMime('text/calendar'),
        ];
    }
}
