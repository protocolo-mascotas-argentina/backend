<?php

namespace App\Services\MobileApp;

use App\Events\PetReunited;
use App\Events\PostDesisted;
use App\Models\AppCaseSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Closes the post a phone case became when its family closes the case in
 * the app: reunited or desisted. Only the phone that sent the case may do
 * it (the caller checks its signature against the stored author key), and
 * a post already closed on the site is left as it is.
 */
class AppCaseClosing
{
    public const string REUNITED = 'R';

    public const string DESISTED = 'I';

    /**
     * Post statuses the app may still close: a lapsed post can still record
     * how it ended.
     */
    private const array CLOSABLE = [PostStatus::ACTIVE->value, PostStatus::EXPIRED->value];

    /**
     * @throws ValidationException
     */
    public function close(AppCaseSubmission $submission, string $status): void
    {
        $post = $submission->post();
        $pet = $post?->petable;
        $user = $submission->user;

        if ($post === null || ! $pet instanceof Pet || $user === null) {
            throw ValidationException::withMessages(['status' => 'El caso todavía no está publicado en misionmascota.org.']);
        }

        if (! in_array($post->status, self::CLOSABLE, true)) {
            $submission->closed_at ??= now();
            $submission->save();

            return;
        }

        if ($status === self::REUNITED) {
            $this->reunite($post, $pet, $submission);
        } else {
            $this->desist($post, $pet, $submission);
        }

        $submission->forceFill(['closed_at' => now()])->save();
    }

    private function reunite(LostPet|FoundPet $post, Pet $pet, AppCaseSubmission $submission): void
    {
        $reunitedPet = DB::transaction(function () use ($post, $submission): ReunitedPet {
            $reunitedPet = ReunitedPet::query()->create([
                'token' => 'APP-'.$submission->id.'-'.Str::random(12),
                'species' => $post->species,
                'gender' => $post->gender,
                'pet_name' => $post->pet_name,
                'reunited_at' => now(),
                'reported_at' => now(),
                'source' => 'mm-mobile',
                'lost_id' => $post instanceof LostPet ? $post->id : null,
                'found_id' => $post instanceof FoundPet ? $post->id : null,
            ]);

            $post->status = PostStatus::REUNITED->value;
            $post->reunited_pet_id = $reunitedPet->id;
            $post->reunited_at = now();
            $post->registerHeartbeat();
            $post->save();

            return $reunitedPet;
        });

        activity()
            ->causedBy($submission->user)
            ->performedOn($post)
            ->withProperties(['type' => 'info', 'app_case_id' => $submission->case_id])
            ->log('declaró el reencuentro desde la app');

        event(new PetReunited($reunitedPet, $pet, $submission->user, [$post]));
    }

    private function desist(LostPet|FoundPet $post, Pet $pet, AppCaseSubmission $submission): void
    {
        $post->status = PostStatus::DESISTED->value;
        $post->registerHeartbeat();
        $post->save();

        activity()
            ->causedBy($submission->user)
            ->performedOn($pet)
            ->withProperties(['type' => 'info', 'app_case_id' => $submission->case_id])
            ->log($post instanceof FoundPet ? 'dio de baja la publicación desde la app' : 'desistió de la búsqueda desde la app');

        /** @var User $user */
        $user = $submission->user;

        event(new PostDesisted($user, $pet, $post));
    }
}
