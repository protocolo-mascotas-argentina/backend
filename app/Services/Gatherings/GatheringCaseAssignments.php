<?php

namespace App\Services\Gatherings;

use App\Enums\PetPostAbility;
use App\Models\FoundPet;
use App\Models\Gathering;
use App\Models\LostPet;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Gatherings taking on lost and found cases. A gathering admin may offer
 * help and the family running the post may ask for it; either side may
 * then update or end the assignment.
 */
class GatheringCaseAssignments
{
    public const STATUSES = ['active', 'completed', 'withdrawn'];

    /**
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        'active' => 'Activo',
        'completed' => 'Completado',
        'withdrawn' => 'Retirado',
    ];

    /**
     * @var array<string, string>
     */
    public const STATUS_BADGES = [
        'active' => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
        'completed' => 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
        'withdrawn' => 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200',
    ];

    public function canManage(User $user, Gathering $gathering, LostPet|FoundPet $post): bool
    {
        return $gathering->isAdmin($user) || $user->can(PetPostAbility::Manage, $post);
    }

    public function isAssigned(Gathering $gathering, LostPet|FoundPet $post): bool
    {
        return $post->gatherings()->whereKey($gathering->id)->exists();
    }

    public function isActivelyAssigned(Gathering $gathering, LostPet|FoundPet $post): bool
    {
        return $post->activeGatherings()->whereKey($gathering->id)->exists();
    }

    /**
     * Assigns the gathering, or brings back an assignment that was completed
     * or withdrawn, so following a case again is the same single action.
     */
    public function follow(Gathering $gathering, LostPet|FoundPet $post, User $assignedBy, ?string $notes = null): void
    {
        if (! $this->isAssigned($gathering, $post)) {
            $this->assign($gathering, $post, $assignedBy, $notes);

            return;
        }

        $this->casesOf($gathering, $post)->updateExistingPivot($post->id, array_filter([
            'status' => 'active',
            'assigned_by' => $assignedBy->id,
            'assigned_at' => now(),
            'notes' => $notes,
        ], fn (mixed $value): bool => $value !== null));
    }

    public function assign(Gathering $gathering, LostPet|FoundPet $post, User $assignedBy, ?string $notes = null): void
    {
        $this->casesOf($gathering, $post)->attach($post->id, [
            'assigned_by' => $assignedBy->id,
            'status' => 'active',
            'notes' => $notes,
            'assigned_at' => now(),
        ]);
    }

    public function unassign(Gathering $gathering, LostPet|FoundPet $post): void
    {
        $this->casesOf($gathering, $post)->detach($post->id);
    }

    public function updateStatus(Gathering $gathering, LostPet|FoundPet $post, string $status, ?string $notes): void
    {
        $this->casesOf($gathering, $post)->updateExistingPivot($post->id, [
            'status' => $status,
            'notes' => $notes,
        ]);
    }

    /**
     * @return BelongsToMany<LostPet, Gathering>|BelongsToMany<FoundPet, Gathering>
     */
    private function casesOf(Gathering $gathering, LostPet|FoundPet $post): BelongsToMany
    {
        return $post instanceof LostPet ? $gathering->lostPets() : $gathering->foundPets();
    }
}
