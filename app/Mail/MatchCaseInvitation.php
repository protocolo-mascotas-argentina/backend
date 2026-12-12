<?php

namespace App\Mail;

use App\Models\MatchCase;
use App\Models\MatchCaseParticipant;
use App\Services\MatchCase\MatchCaseContactCard;
use App\Services\MatchCase\MatchCaseContacts;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * First contact with a family about a coincidence that was whitelisted as worth
 * checking. Carries the participant's personal link so they can answer without
 * an account, and the counterpart's contact details so they can call today.
 */
class MatchCaseInvitation extends Mailable
{
    use Queueable, SerializesModels;

    public string $actionUrl;

    public int $expiryDays;

    public ?MatchCaseContactCard $counterpartCard = null;

    public function __construct(
        public MatchCase $matchCase,
        public MatchCaseParticipant $participant,
    ) {
        $this->actionUrl = $participant->actionUrl();
        $this->expiryDays = (int) config('biz.match_cases.expiry_days', 14);

        if ($matchCase->contactsAreVisible()) {
            $contacts = app(MatchCaseContacts::class);
            $counterpart = $matchCase->participantFor($participant->role->counterpart());

            $this->counterpartCard = $contacts->cardFor($counterpart);
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [
                new Address(config('mail.from.address'), config('mail.from.name')),
            ],
            subject: "[{$this->matchCase->reference()}] Posible coincidencia con tu publicación - Misión Mascota",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.match-case.invitation',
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
