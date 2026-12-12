<?php

namespace App\Mail;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/**
 * The one reminder a family that published before confirming its e-mail
 * gets: confirm it, or the post is hidden when its wait runs out.
 */
class ConfirmEmailToKeepPost extends Mailable
{
    use Queueable, SerializesModels;

    public string $verificationUrl;

    public function __construct(public User $user, public LostPet|FoundPet $post)
    {
        $this->verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes((int) config('auth.verification.expire', 60)),
            ['id' => $user->id, 'hash' => sha1($user->email)],
        );
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [new Address(config('mail.from.address'), config('mail.from.name'))],
            subject: 'Confirmá tu e-mail para que el aviso de '.$this->petName().' siga visible',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.quick-post.confirm-email',
            with: ['petName' => $this->petName()],
        );
    }

    private function petName(): string
    {
        return trim((string) $this->post->pet_name) ?: ($this->post instanceof LostPet ? 'tu mascota' : 'la mascota');
    }
}
