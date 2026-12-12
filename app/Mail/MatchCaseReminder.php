<?php

namespace App\Mail;

use App\Models\MatchCase;
use App\Models\MatchCaseParticipant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Single nudge sent to a family that never answered about a coincidence.
 */
class MatchCaseReminder extends Mailable
{
    use Queueable, SerializesModels;

    public string $actionUrl;

    public int $expiryDays;

    public function __construct(
        public MatchCase $matchCase,
        public MatchCaseParticipant $participant,
    ) {
        $this->actionUrl = $participant->actionUrl();
        $this->expiryDays = (int) config('biz.match_cases.expiry_days', 14);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [
                new Address(config('mail.from.address'), config('mail.from.name')),
            ],
            subject: "[{$this->matchCase->reference()}] Seguimos esperando tu respuesta sobre una coincidencia - Misión Mascota",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.match-case.reminder',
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
