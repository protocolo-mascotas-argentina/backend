<?php

namespace App\Mail;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * "Somebody wrote to you" nudge for the internal inbox. It never carries the
 * message itself: scam content should not ride inside our own email, and the
 * reply has to happen in the inbox anyway.
 */
class InboxMessageReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Conversation $conversation,
        public User $recipient,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: $this->senderName().' te escribió - Misión Mascota',
        );
    }

    public function content(): Content
    {
        $pet = $this->conversation->pet();

        return new Content(
            view: 'emails.inbox.message-received',
            with: [
                'recipientName' => Str::before((string) $this->recipient->name, ' ') ?: 'Hola',
                'senderName' => $this->senderName(),
                'about' => $pet !== null ? trim(($pet->name ?: 'la publicación').' ('.$pet->referenceCompact().')') : null,
                'threadUrl' => route('inbox.show', $this->conversation),
            ],
        );
    }

    private function senderName(): string
    {
        $latest = $this->conversation->messages()
            ->authoredByOthersThan($this->recipient)
            ->reorder('id', 'desc')
            ->first();

        if (! $latest instanceof Message || $latest->sent_as_staff) {
            return 'El equipo de Misión Mascota';
        }

        return Str::before($latest->authorNameFor(), ' ') ?: 'Alguien';
    }
}
