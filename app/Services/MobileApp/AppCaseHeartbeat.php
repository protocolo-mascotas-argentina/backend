<?php

namespace App\Services\MobileApp;

use App\Models\AppCaseSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Services\Velitas\Velitas;
use Illuminate\Validation\ValidationException;

/**
 * The family answering the app's weekly question: still searching (lost) or
 * still keeping the animal (found). On the site that is a velita: it renews
 * the post when due, moves it up the wall at most once per window and
 * answers pending check-ins. When no velita can be lit (switched off, or one
 * lit recently) the post still gets everything else a velita does.
 *
 * The phone signs the heartbeat with the key that sent the case, so only it
 * may keep the post alive; a post closed on the site is left closed.
 */
class AppCaseHeartbeat
{
    public function __construct(private Velitas $velitas) {}

    /**
     * @throws ValidationException
     */
    public function beat(AppCaseSubmission $submission): void
    {
        $post = $submission->post();
        $user = $submission->user;

        if (! ($post instanceof LostPet || $post instanceof FoundPet) || $user === null) {
            throw ValidationException::withMessages(['sig' => 'El caso todavía no está publicado en misionmascota.org.']);
        }

        if ($this->velitas->light($user, $post) !== null) {
            return;
        }

        if ($this->velitas->keepAlive($user, $post)) {
            activity()
                ->causedBy($user)
                ->performedOn($post)
                ->withProperties(['type' => 'info', 'app_case_id' => $submission->case_id])
                ->log('confirmó desde la app que el caso sigue abierto');
        }
    }
}
