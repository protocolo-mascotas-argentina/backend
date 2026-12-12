<?php

namespace App\Mail;

use App\Models\PostOwnershipOffer;
use App\Services\Ownership\PostOwnershipTransfer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells an account the team offers them a pet post; they answer on the post
 * page. Sent by {@see PostOwnershipTransfer::offer()}.
 */
class PostOwnershipOffered extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public PostOwnershipOffer $offer) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [new Address(config('mail.from.address'), config('mail.from.name'))],
            subject: 'Te ofrecen quedarte a cargo de un aviso - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ownership.offered',
            with: [
                'user' => $this->offer->toUser,
                'petName' => $this->offer->post?->petable?->name ?: 'la mascota',
                'expiresAt' => $this->offer->expires_at,
                'actionUrl' => route('pet.profile', $this->offer->post?->petable_id).'#traspaso',
            ],
        );
    }
}
