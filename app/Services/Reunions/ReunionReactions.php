<?php

namespace App\Services\Reunions;

use App\Enums\NotificationType;
use App\Enums\ReunionReactionKind;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\ReunionReaction;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Services\Notifications\UserNotifier;

/**
 * One-tap reactions on a reunions wall card.
 */
class ReunionReactions
{
    public function __construct(
        private readonly ReunionWall $wall,
        private readonly UserNotifier $notifier,
    ) {}

    /**
     * Add the reaction, or take it back if the user already left it.
     *
     * @return array{reacted: bool, counts: array<string, int>}
     */
    public function toggle(User $user, ReunitedPet|LostPet|FoundPet $subject, ReunionReactionKind $kind): array
    {
        $existing = $subject->reunionReactions()
            ->where('user_id', $user->id)
            ->where('kind', $kind->value)
            ->first();

        if ($existing !== null) {
            $existing->delete();
        } else {
            $subject->reunionReactions()->create(['user_id' => $user->id, 'kind' => $kind]);

            $this->celebrateMilestone($subject);
        }

        return [
            'reacted' => $existing === null,
            'counts' => $this->countsFor($subject),
        ];
    }

    /**
     * Tell the owner, once per milestone, how many people celebrated their
     * reunion. Taking reactions back never lowers the milestone, so toggling
     * cannot replay a notification.
     */
    private function celebrateMilestone(ReunitedPet|LostPet|FoundPet $subject): void
    {
        $people = $subject->reunionReactions()->distinct()->count('user_id');

        $reached = collect((array) config('biz.reunited.wall.reaction_milestones', []))
            ->map(fn (mixed $milestone): int => (int) $milestone)
            ->filter(fn (int $milestone): bool => $milestone <= $people && $milestone > $subject->reunions_wall_milestone)
            ->max();

        if ($reached === null) {
            return;
        }

        $subject->update(['reunions_wall_milestone' => $reached]);

        $owner = $this->wall->notifiableOwner($subject);

        if ($owner === null) {
            return;
        }

        $name = $this->wall->petNameOf($subject);

        $this->notifier->send(
            $owner,
            NotificationType::PostLifecycle,
            "{$reached} personas celebraron el reencuentro de {$name} 💜",
            "La comunidad se emocionó con la vuelta a casa de {$name}. Gracias por contarnos el final feliz.",
            route('reunions.index'),
        );
    }

    /**
     * @return array<string, int>
     */
    public function countsFor(ReunitedPet|LostPet|FoundPet $subject): array
    {
        $counts = ReunionReaction::query()
            ->where('reactable_type', $subject::class)
            ->where('reactable_id', $subject->id)
            ->pluck('kind')
            ->countBy(fn (ReunionReactionKind $kind): string => $kind->value)
            ->all();

        return array_merge(array_fill_keys(array_column(ReunionReactionKind::cases(), 'value'), 0), $counts);
    }
}
