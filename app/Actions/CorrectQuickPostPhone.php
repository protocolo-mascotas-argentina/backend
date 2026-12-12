<?php

namespace App\Actions;

use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * The "Corregir" next to the phone read back after a quick post: the number
 * goes on the account and on the published post's contact. The form
 * submission keeps what was sent, as it always does.
 */
class CorrectQuickPostPhone
{
    /**
     * @throws ValidationException
     */
    public function handle(User $user, FormSubmission $submission, string $phone): void
    {
        $post = $submission->reportable;

        if (! ($post instanceof LostPet || $post instanceof FoundPet) || $post->contact === null) {
            throw ValidationException::withMessages([
                'contact_phone' => 'Tu aviso se está terminando de publicar. Probá de nuevo en unos segundos.',
            ]);
        }

        $previous = $post->contact->mobile;

        $post->contact->mobile = $phone;
        $post->contact->save();

        $user->phone = $phone;
        $user->save();

        activity()
            ->causedBy($user)
            ->performedOn($post)
            ->withProperties(['type' => 'info', 'event_id' => $submission->event_id, 'from' => $previous, 'to' => $phone])
            ->log('corrigió el teléfono del aviso');
    }
}
