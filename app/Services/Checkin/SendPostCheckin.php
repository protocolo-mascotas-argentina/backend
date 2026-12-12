<?php

namespace App\Services\Checkin;

use App\Mail\PostCheckinEmail;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PostCheckin;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Mail\OutboundMail;
use App\Services\Posts\ResolvePostRecipient;
use Exception;

/**
 * Sends the "are you still there?" check-in for a post and records it, so the
 * moderator can see on the post whether we already asked and what came back.
 *
 * @phpstan-type SendResult array{ok: bool, message: string, checkin: PostCheckin|null}
 */
class SendPostCheckin
{
    /**
     * How long the answer link stays usable.
     */
    public const LINK_DAYS = 30;

    public function __construct(private ResolvePostRecipient $resolver) {}

    /**
     * @return SendResult
     */
    public function handle(LostPet|FoundPet|SeenPet $post, ?User $moderator = null, bool $force = false): array
    {
        $recipient = $this->resolver->handle($post);

        if ($recipient === null) {
            return $this->fail('Este caso no tiene un email donde escribir (ni en la cuenta ni en el contacto).');
        }

        if (! $force) {
            $pending = $this->pendingFor($post);

            if ($pending !== null) {
                return $this->fail(
                    'Ya le mandamos un chequeo el '.$pending->sent_at->format('d/m/Y H:i').
                    ' y todavía no respondió. Usá "Reenviar de todos modos" si querés insistir.'
                );
            }
        }

        $checkin = PostCheckin::create([
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->getKey(),
            'pet_id' => $post->petable_id,
            'user_id' => $recipient['user_id'],
            'email' => $recipient['email'],
            'name' => $recipient['name'],
            'expires_at' => now()->addDays(self::LINK_DAYS),
        ]);

        $checkin->setRelation('post', $post);

        try {
            OutboundMail::send(new PostCheckinEmail($checkin), $recipient['email']);
        } catch (Exception $e) {
            $checkin->delete();

            return $this->fail('Error al encolar el email: '.$e->getMessage());
        }

        $checkin->update([
            'sent_at' => now(),
            'sent_by_user_id' => $moderator?->getKey(),
        ]);

        activity()
            ->performedOn($post)
            ->causedBy($moderator)
            ->withProperties(['type' => 'info', 'email' => $recipient['email']])
            ->log('envió un chequeo de estado al responsable del caso');

        return [
            'ok' => true,
            'message' => 'Chequeo enviado a '.$recipient['email'].'.',
            'checkin' => $checkin,
        ];
    }

    /**
     * The check-in we are still waiting an answer for, if any.
     */
    public function pendingFor(LostPet|FoundPet|SeenPet $post): ?PostCheckin
    {
        return PostCheckin::query()
            ->where('post_type', $post->getMorphClass())
            ->where('post_id', $post->getKey())
            ->whereNotNull('sent_at')
            ->whereNull('responded_at')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest('sent_at')
            ->first();
    }

    /**
     * @return SendResult
     */
    private function fail(string $message): array
    {
        return ['ok' => false, 'message' => $message, 'checkin' => null];
    }
}
