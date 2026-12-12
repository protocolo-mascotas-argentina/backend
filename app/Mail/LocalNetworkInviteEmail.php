<?php

namespace App\Mail;

use App\Models\LocalNetworkInvite;
use App\Models\LocalNetworkMission;
use App\Models\Pet;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LocalNetworkInviteEmail extends Mailable
{
    use Queueable, SerializesModels;

    public string $inviteUrl;

    public string $optOutUrl;

    /** @var Collection<int, Pet> */
    public Collection $cases;

    public ?LocalNetworkMission $firstMission;

    public function __construct(public LocalNetworkInvite $invite)
    {
        $this->inviteUrl = $invite->signedUrl();
        $this->optOutUrl = $invite->optOutUrl();
        $this->cases = $invite->localNetwork->pets()->orderBy('pets.id')->get();
        $this->firstMission = $invite->localNetwork->missions()->open()->whereNotNull('pet_id')->oldest('id')->first();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [
                new Address(config('mail.from.address'), config('mail.from.name')),
            ],
            to: [$this->invite->email],
            subject: 'Te invitamos a una Red Local de Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.local-network-invite',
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
