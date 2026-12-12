<?php

namespace App\Mail;

use App\Models\CalcoAccessRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The request for the calco print files was not approved, with the reason
 * staff gave and the packs as the way to still get calcos.
 */
class CalcoAccessRejected extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CalcoAccessRequest $accessRequest) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: 'Sobre tu pedido de archivos de calcos - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.calcos.access-rejected',
            with: ['actionUrl' => route('store.calcos.index')],
        );
    }
}
