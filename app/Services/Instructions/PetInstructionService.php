<?php

namespace App\Services\Instructions;

use App\Models\PetInstructionAcceptance;
use App\Models\PetInstructionSet;
use App\Models\User;
use App\Utils\Enums\PostType;
use App\Utils\Enums\Species;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Resolves the block of instructions a family has to read before a posting
 * form opens, and keeps the record of who accepted which revision.
 */
class PetInstructionService
{
    /**
     * The set for this post type, preferring the one written for the species
     * and falling back to the one that covers every species.
     */
    public function setFor(PostType $postType, Species $species): ?PetInstructionSet
    {
        $sets = PetInstructionSet::query()
            ->enabled()
            ->where('post_type', $postType->value)
            ->whereIn('species', [$species->value, Species::ANY->value])
            ->with(['items' => fn ($query) => $query->where('enabled', true)])
            ->get();

        $set = $sets->firstWhere('species', $species) ?? $sets->firstWhere('species', Species::ANY);

        // A set with nothing left to read is a step that would show an empty
        // page and still demand a tick, so treat it as absent.
        return $set?->items->isNotEmpty() ? $set : null;
    }

    /**
     * The set this user still owes a read, or null when there is nothing to
     * show: no set configured, or they already accepted the current revision.
     */
    public function pendingFor(?User $user, PostType $postType, Species $species): ?PetInstructionSet
    {
        $set = $this->setFor($postType, $species);

        if ($set === null || $user === null) {
            return $set;
        }

        return $this->hasAccepted($user, $set) ? null : $set;
    }

    public function hasAccepted(User $user, PetInstructionSet $set): bool
    {
        return PetInstructionAcceptance::query()
            ->where('user_id', $user->id)
            ->where('pet_instruction_set_id', $set->id)
            ->where('revision', $set->revision)
            ->exists();
    }

    public function recordAcceptance(User $user, PetInstructionSet $set, Request $request): PetInstructionAcceptance
    {
        return PetInstructionAcceptance::firstOrCreate([
            'user_id' => $user->id,
            'pet_instruction_set_id' => $set->id,
            'revision' => $set->revision,
        ], [
            'accepted_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);
    }

    /**
     * Called from the posting endpoints: the tick on the first wizard step is
     * the only thing that lets a submission through while a read is pending.
     *
     * @throws ValidationException
     */
    public function guardAcceptance(User $user, PostType $postType, Species $species, Request $request): void
    {
        $set = $this->pendingFor($user, $postType, $species);

        if ($set === null) {
            return;
        }

        if (! $request->boolean('instructions_accepted')) {
            throw ValidationException::withMessages([
                'instructions_accepted' => 'Tenés que leer y aceptar las indicaciones antes de publicar.',
            ]);
        }

        $this->recordAcceptance($user, $set, $request);
    }
}
