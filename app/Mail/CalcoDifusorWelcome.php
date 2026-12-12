<?php

namespace App\Mail;

use App\Models\CalcoDifusor;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent once when someone signs up to take calcos to their area: the short
 * script, the link to register shops and the few rules that matter.
 */
class CalcoDifusorWelcome extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CalcoDifusor $difusor) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: 'Gracias por llevar las calcos a tu barrio - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.calcos.difusor-welcome',
            with: ['actionUrl' => route('store.calcos.difusion').'#guia'],
        );
    }
}
