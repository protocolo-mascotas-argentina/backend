<?php

namespace App\Mail;

use App\Models\CalcoPackage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A week after a package's download window closed: did the calcos get
 * printed, and where did they go?
 */
class CalcoPackageFollowup extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CalcoPackage $package) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: '¿Ya imprimiste tus calcos? - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.calcos.package-followup',
            with: [
                'actionUrl' => route('store.calcos.print.packages.followup', $this->package),
                'instructionsUrl' => route('store.calcos.instrucciones'),
            ],
        );
    }
}
