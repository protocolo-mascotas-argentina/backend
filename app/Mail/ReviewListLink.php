<?php

namespace App\Mail;

use App\Models\ReviewList;
use App\Models\ReviewListRecipient;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A fresh personal link, asked for by the family after the previous one
 * lapsed. It always goes to the address on file.
 */
class ReviewListLink extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ReviewList $reviewList,
        public ReviewListRecipient $recipient,
        public string $actionUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: "[{$this->reviewList->reference()}] Tu nuevo enlace para revisar las coincidencias - Misión Mascota",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.review-list.link',
            with: [
                'linkDays' => max(1, intdiv((int) config('biz.review_lists.link_hours', 72), 24)),
            ],
        );
    }
}
