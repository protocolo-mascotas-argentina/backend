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

class MeetupCancelled extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Meetup $meetup, public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: "Se canceló la charla \"{$this->meetup->title}\" - Misión Mascota",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.meetups.cancelled',
            with: [
                'actionUrl' => route('meetups.index'),
            ],
        );
    }
}
