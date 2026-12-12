<?php

namespace App\Mail;

use App\Models\FoundPet;
use App\Models\LostPet;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Asks the holder of a quick post to fill in what it still lacks. The last
 * call, a day later, is only about size and colour.
 */
class CompleteYourPost extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * What each gap is called in the email.
     *
     * @var array<string, string>
     */
    public const GAP_LABELS = [
        'size' => 'el tamaño',
        'coat_colors' => 'el color',
        'photos' => 'más fotos',
        'collar' => 'cómo es el collar',
        'age' => 'la edad aproximada',
        'breed' => 'la raza',
        'coat_length' => 'el largo del pelo',
    ];

    /**
     * @param  list<string>  $gaps
     */
    public function __construct(
        public LostPet|FoundPet $post,
        public array $gaps,
        public bool $lastCall = false,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [new Address(config('mail.from.address'), config('mail.from.name'))],
            subject: ($this->lastCall ? 'Falta un paso para que comparen a ' : 'Completá el aviso de ').$this->petName().' - Misión Mascota',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.post-completion.reminder',
            with: [
                'user' => $this->post->user,
                'petName' => $this->petName(),
                'missing' => array_values(array_intersect_key(self::GAP_LABELS, array_flip($this->gaps))),
                'lastCall' => $this->lastCall,
                'actionUrl' => route('pet.completion.show', $this->post->petable),
            ],
        );
    }

    private function petName(): string
    {
        return trim((string) $this->post->pet_name) ?: ($this->post instanceof LostPet ? 'tu mascota' : 'la mascota');
    }
}
