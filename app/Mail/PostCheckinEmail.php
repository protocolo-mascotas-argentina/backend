<?php

namespace App\Mail;

use App\Models\PostCheckin;
use App\Services\Checkin\CheckinQuestionnaire;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Asks the person behind a post whether the case is still alive. Every option
 * links to the check-in page with that answer pre-selected; nothing is recorded
 * until they confirm there, so a mail scanner following the links changes
 * nothing.
 */
class PostCheckinEmail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public PostCheckin $checkin) {}

    public function envelope(): Envelope
    {
        $post = $this->checkin->post;

        $subject = $post === null
            ? '¿Cómo sigue tu caso? - Misión Mascota'
            : app(CheckinQuestionnaire::class)->question($post).' - Misión Mascota';

        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [
                new Address(config('mail.from.address'), config('mail.from.name')),
            ],
            subject: $subject,
        );
    }

    public function content(): Content
    {
        $questionnaire = app(CheckinQuestionnaire::class);
        $post = $this->checkin->post;

        return new Content(
            view: 'emails.post-checkin',
            with: [
                'checkin' => $this->checkin,
                'post' => $post,
                'petName' => $post === null ? 'la mascota' : $questionnaire->petName($post),
                'question' => $post === null ? '¿Cómo sigue tu caso?' : $questionnaire->question($post),
                'intro' => $post === null ? '' : $questionnaire->intro($post),
                'options' => $post === null ? [] : $questionnaire->options($post),
                'checkinUrl' => $this->checkin->url(),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
