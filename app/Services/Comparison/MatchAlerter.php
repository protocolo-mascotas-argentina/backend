<?php

namespace App\Services\Comparison;

use App\Enums\MatchAlertReason;
use App\Events\PetMatchDetected;
use App\Events\PetSightingMatchDetected;
use App\Models\FoundPet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Settings\MatchingSettings;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Decides when a lost vs found or lost vs seen pair is worth alerting about,
 * and alerts exactly once per pair.
 *
 * A pair qualifies the first time its structural match beats the threshold, or
 * when it sits just below (down to {@see ESCALATION_FLOOR_RATIO} of the
 * threshold) and its photos look alike. Photos only ever escalate: a low photo
 * score never holds back a structural alert. Sightings only alert while urgent.
 *
 * Qualifying is tracked with `notified_at`, not with row creation, so a pair
 * that was first scored before the AI completed the pet's traits still alerts
 * when a later rescore pushes it over.
 */
class MatchAlerter
{
    public const ESCALATION_FLOOR_RATIO = 0.8;

    public function __construct(private readonly MatchingSettings $settings) {}

    public function escalationFloor(): float
    {
        return $this->settings->matchThreshold * self::ESCALATION_FLOOR_RATIO;
    }

    public function reasonFor(PetComparison|PetSightseeing $pair): ?MatchAlertReason
    {
        if ($pair instanceof PetSightseeing && ! $pair->isUrgent()) {
            return null;
        }

        if ($pair->match > $this->settings->matchThreshold) {
            return MatchAlertReason::Structural;
        }

        if ($pair->match < $this->escalationFloor()) {
            return null;
        }

        $photoScore = $pair->photoSimilarityScore();

        return $photoScore !== null && $photoScore >= $this->settings->photoEscalationScore
            ? MatchAlertReason::Photo
            : null;
    }

    /**
     * Alert about the pair if it qualifies and nobody was told yet.
     */
    public function evaluate(PetComparison|PetSightseeing $pair): bool
    {
        if ($pair->notified_at !== null) {
            return false;
        }

        if ($pair instanceof PetSightseeing && ! $pair->isUrgent()) {
            return false;
        }

        if ($pair->match >= $this->escalationFloor() && $pair->match <= $this->settings->matchThreshold) {
            $pair->load('counterpartPhotoSimilarities');
        }

        $reason = $this->reasonFor($pair);

        if ($reason === null) {
            return false;
        }

        $claimed = $pair->newQuery()
            ->whereKey($pair->getKey())
            ->whereNull('notified_at')
            ->update([
                'notified_at' => now(),
                'alert_reason' => $reason->value,
                'photo_score' => $pair->photoSimilarityScore(),
            ]);

        if ($claimed === 0) {
            return false;
        }

        $pair->refresh();

        activity()
            ->performedOn($pair)
            ->withProperties(['type' => 'info', 'reason' => $reason->value])
            ->log($pair instanceof PetComparison
                ? 'Detectamos posible coincidencia buscado vs encontrado'
                : 'detectó posible coincidencia buscado vs avistado');

        $pair instanceof PetComparison
            ? event(new PetMatchDetected($pair))
            : event(new PetSightingMatchDetected($pair));

        return true;
    }

    /**
     * Whether a photo check could change or explain the outcome for this pair:
     * plausible on structure, not photo-scored yet and, for a sighting, fresh.
     */
    public function wantsPhotoCheck(PetComparison|PetSightseeing $pair): bool
    {
        if ($pair->match < $this->escalationFloor()) {
            return false;
        }

        if ($pair instanceof PetSightseeing && ! $pair->isUrgent()) {
            return false;
        }

        return $pair->photoSimilarityScore() === null;
    }

    /**
     * Re-evaluate every pending pair of a found or seen post, typically right
     * after its photos were scored.
     */
    public function evaluatePairsOf(FoundPet|SeenPet $post): int
    {
        $pairs = $this->pendingPairsOf($post);

        return $pairs->filter(fn (PetComparison|PetSightseeing $pair): bool => $this->evaluate($pair))->count();
    }

    /**
     * @return EloquentCollection<int, PetComparison>|EloquentCollection<int, PetSightseeing>
     */
    private function pendingPairsOf(FoundPet|SeenPet $post): EloquentCollection
    {
        if ($post instanceof FoundPet) {
            return PetComparison::query()
                ->where('found_pet_id', $post->getKey())
                ->whereNull('notified_at')
                ->where('match', '>=', $this->escalationFloor())
                ->get();
        }

        return PetSightseeing::query()
            ->where('seen_pet_id', $post->getKey())
            ->with('seenPet')
            ->whereNull('notified_at')
            ->where('match', '>=', $this->escalationFloor())
            ->get();
    }
}
