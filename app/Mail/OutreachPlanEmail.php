<?php

namespace App\Mail;

use App\Models\OutreachPlan;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OutreachPlanEmail extends Mailable
{
    use Queueable, SerializesModels;

    public string $planUrl;

    public function __construct(
        public OutreachPlan $plan,
        public string $recipientEmail,
        public string $recipientName = '',
    ) {
        $this->planUrl = $plan->signedUrl();
    }

    public function envelope(): Envelope
    {
        $pet = $this->plan->pet;

        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [
                new Address(config('mail.from.address'), config('mail.from.name')),
            ],
            to: [new Address($this->recipientEmail, $this->recipientName !== '' ? $this->recipientName : $this->recipientEmail)],
            subject: "Grupos para difundir la búsqueda de {$pet?->name} (MMN {$pet?->id})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.outreach-plan',
            with: [
                'targets' => $this->plan->targets()->with('socialGroup')->get(),
                'petProfileUrl' => route('pet.profile', $this->plan->pet_id),
            ],
        );
    }
}
