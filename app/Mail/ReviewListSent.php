<?php

namespace App\Mail;

use App\Models\ReviewList;
use App\Models\ReviewListRecipient;
use App\Services\ReviewList\ReviewListPresenter;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A review list landing in a family's inbox: every pair that involves their
 * post, photos first, so the animal catches their eye before any text does.
 * The personal link opens the other side's contact details for a few days.
 */
class ReviewListSent extends Mailable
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
            replyTo: [
                new Address(config('mail.from.address'), config('mail.from.name')),
            ],
            subject: "[{$this->reviewList->reference()}] {$this->recipient->question()} Revisá estas fotos - Misión Mascota",
        );
    }

    public function content(): Content
    {
        $this->recipient->setRelation('reviewList', $this->reviewList);

        return new Content(
            view: 'emails.review-list.sent',
            with: [
                'cards' => app(ReviewListPresenter::class)->cardsFor($this->recipient),
                'linkDays' => max(1, intdiv((int) config('biz.review_lists.link_hours', 72), 24)),
            ],
        );
    }
}
