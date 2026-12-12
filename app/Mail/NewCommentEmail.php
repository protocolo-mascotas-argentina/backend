<?php

namespace App\Mail;

use App\Models\Pet;
use BeyondCode\Comments\Comment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the person behind a post that somebody commented on it. The comment is
 * quoted in full and the button lands on the comments block of the post.
 */
class NewCommentEmail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Comment $comment,
        public Pet $pet,
        public string $recipientName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [
                new Address(config('mail.from.address'), config('mail.from.name')),
            ],
            subject: 'Nuevo comentario en '.$this->petName().' - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new-comment',
            with: [
                'petName' => $this->petName(),
                'commenterName' => $this->commenterName(),
                'commentText' => $this->comment->comment,
                'commentedAt' => $this->comment->created_at?->format('d/m/Y H:i'),
                'postUrl' => route('pet.profile', $this->pet).'#comentarios',
                'preferencesUrl' => route('notifications.index'),
                'recipientName' => $this->recipientName,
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

    /**
     * Falls back when the account behind the comment is gone.
     */
    private function commenterName(): string
    {
        $commentator = $this->comment->commentator()->first();

        return $commentator === null ? 'Alguien' : (string) $commentator->getAttribute('name');
    }

    private function petName(): string
    {
        return $this->pet->name ?: 'tu publicación';
    }
}
