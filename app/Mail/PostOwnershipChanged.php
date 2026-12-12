<?php

namespace App\Mail;

use App\Models\PostOwnershipOffer;
use App\Models\SeenPet;
use App\Services\Ownership\PostOwnershipTransfer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A pet post changed hands, sent by {@see PostOwnershipTransfer}: to the former
 * holder always, and to the new one when the team handed it over without
 * asking. Never carries contact details.
 */
class PostOwnershipChanged extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public PostOwnershipOffer $offer, public bool $forNewHolder) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [new Address(config('mail.from.address'), config('mail.from.name'))],
            subject: $this->forNewHolder
                ? 'Quedaste a cargo de un aviso - Misión Mascota'
                : 'Tu aviso pasó a otra cuenta - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ownership.changed',
            with: [
                'user' => $this->forNewHolder ? $this->offer->toUser : $this->offer->fromUser,
                'forNewHolder' => $this->forNewHolder,
                'newHolderName' => $this->offer->toUser->name,
                'keptInFamily' => $this->offer->keep_previous_holder && ! $this->offer->post instanceof SeenPet,
                'petName' => $this->offer->post?->petable?->name ?: 'la mascota',
                'actionUrl' => route('pet.profile', $this->offer->post?->petable_id),
            ],
        );
    }
}
