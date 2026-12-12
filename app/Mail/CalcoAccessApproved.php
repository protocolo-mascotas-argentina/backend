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
 * The calco print files are open to this person: which models and until when.
 */
class CalcoAccessApproved extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CalcoAccessRequest $accessRequest) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: 'Ya podés descargar los archivos de las calcos - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.calcos.access-approved',
            with: ['actionUrl' => route('store.calcos.print')],
        );
    }
}
