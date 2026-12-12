<?php

namespace App\Mail;

use App\Models\AppCaseSubmission;
use App\Services\MobileApp\AppCaseSubmissions;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/**
 * The code a family types in the phone app to publish its case on the site,
 * and a link that does the same from the e-mail (and logs them in).
 */
class AppCaseVerificationCode extends Mailable
{
    use Queueable, SerializesModels;

    public string $verificationUrl;

    public function __construct(public AppCaseSubmission $submission, public string $code)
    {
        $this->verificationUrl = URL::temporarySignedRoute(
            'mobile-app.cases.verify',
            now()->addHours(AppCaseSubmissions::LINK_HOURS),
            ['submission' => $submission->id],
        );
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: $this->code.' es tu código para publicar en Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.mobile-app.verification-code',
            with: [
                'minutes' => AppCaseSubmissions::CODE_MINUTES,
                'petName' => $this->petName(),
            ],
        );
    }

    private function petName(): string
    {
        $name = trim((string) ($this->submission->postDraft?->payload['pet_name'] ?? ''));

        return $name !== '' ? $name : 'la mascota';
    }
}
