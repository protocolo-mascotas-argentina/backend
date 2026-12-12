<?php

namespace App\Services\CaseReview;

use App\Enums\CaseReviewDecision;
use App\Enums\CaseReviewSpareStatus;
use App\Enums\PetPostKind;
use App\Models\CaseReviewItem;
use App\Models\CaseReviewMark;
use App\Models\CaseReviewSpare;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Notifications\UrgentSightingSparedTelegram;
use App\Services\MatchCase\MatchCaseGate;
use App\Services\Process\Geo\DistanceCalc;
use App\Services\Process\PetCompare\PetCompare;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Setting a pair aside for a deeper look, and what moderation does with it.
 *
 * A family's spare reaches the moderation queue (an urgent sighting pings the
 * team on Telegram right away). Only a moderator promotes: the pair becomes a
 * comparison or sighting marked as rescued, listed whatever its score, and a
 * found pair goes straight into a coincidence case between both families.
 */
class CaseReviewSpares
{
    public function __construct(
        private readonly CaseReviewAccess $access,
        private readonly PetCompare $petCompare,
        private readonly DistanceCalc $distanceCalc,
        private readonly MatchCaseGate $matchCaseGate,
    ) {}

    public function spare(CaseReviewItem $item, LostPet $lostPet, User $viewer): CaseReviewSpare
    {
        $byStaff = $this->access->isStaff($viewer) && ! $this->access->isOwner($viewer, $lostPet);

        $spare = DB::transaction(function () use ($item, $lostPet, $viewer, $byStaff): CaseReviewSpare {
            CaseReviewMark::query()->updateOrCreate(
                ['case_review_item_id' => $item->id, 'user_id' => $viewer->id],
                ['decision' => CaseReviewDecision::Spared],
            );

            return CaseReviewSpare::query()->firstOrCreate([
                'lost_pet_id' => $lostPet->id,
                'kind' => $item->kind,
                'counterpart_id' => $item->counterpart_id,
                'user_id' => $viewer->id,
            ], [
                'case_review_item_id' => $item->id,
                'by_staff' => $byStaff,
                'urgent' => $item->urgent,
                'status' => CaseReviewSpareStatus::Open,
            ]);
        });

        if ($spare->wasRecentlyCreated && $spare->urgent && ! $byStaff) {
            $this->alertTeam($spare);
        }

        return $spare;
    }

    /**
     * Takes a spare back while moderation has not handled it yet.
     */
    public function unspare(CaseReviewItem $item, LostPet $lostPet, User $viewer): void
    {
        DB::transaction(function () use ($item, $lostPet, $viewer): void {
            CaseReviewSpare::query()
                ->where('lost_pet_id', $lostPet->id)
                ->where('kind', $item->kind)
                ->where('counterpart_id', $item->counterpart_id)
                ->where('user_id', $viewer->id)
                ->where('status', CaseReviewSpareStatus::Open)
                ->delete();

            CaseReviewMark::query()
                ->where('case_review_item_id', $item->id)
                ->where('user_id', $viewer->id)
                ->update(['decision' => CaseReviewDecision::Seen]);
        });
    }

    /**
     * @throws CaseReviewNotBuildable when the counterpart post is gone
     */
    public function promote(CaseReviewSpare $spare, User $moderator): PetComparison|PetSightseeing
    {
        $counterpart = $spare->counterpart();

        if ($counterpart === null) {
            throw new CaseReviewNotBuildable('La publicación ya no existe.');
        }

        $pair = DB::transaction(function () use ($spare, $moderator, $counterpart): PetComparison|PetSightseeing {
            $pair = $this->pairFor($spare->lostPet, $counterpart);
            $pair->forceFill(['rescued_at' => $pair->rescued_at ?? now(), 'rescued_by_user_id' => $pair->rescued_by_user_id ?? $moderator->id])->save();

            $this->close($spare, CaseReviewSpareStatus::Promoted, $moderator);

            return $pair;
        });

        if ($pair instanceof PetComparison) {
            $this->matchCaseGate->forcePromote($pair, $moderator);
        }

        activity()
            ->causedBy($moderator)
            ->performedOn($pair)
            ->withProperties(['type' => 'info', 'spare_id' => $spare->id])
            ->log('pasó a posible coincidencia un par reservado en el repaso caso por caso');

        return $pair;
    }

    public function dismiss(CaseReviewSpare $spare, User $moderator): void
    {
        $this->close($spare, CaseReviewSpareStatus::Dismissed, $moderator);
    }

    /**
     * The engine's own row for the pair, or a new one scored by the same code.
     */
    private function pairFor(LostPet $lostPet, FoundPet|SeenPet $counterpart): PetComparison|PetSightseeing
    {
        $lostPet->loadMissing(['petable.tags', 'location']);
        $counterpart->loadMissing(['petable.tags', 'location']);

        $model = $counterpart instanceof FoundPet ? PetComparison::class : PetSightseeing::class;
        $column = $counterpart instanceof FoundPet ? 'found_pet_id' : 'seen_pet_id';

        $existing = $model::query()->where('lost_pet_id', $lostPet->id)->where($column, $counterpart->id)->first();

        if ($existing !== null) {
            return $existing;
        }

        $distance = $this->distance($lostPet, $counterpart);

        try {
            $score = $this->petCompare->getScore($lostPet->petable, $counterpart->petable, $distance);
            $match = $this->petCompare->getMatchPercentage($score);
        } catch (Throwable $e) {
            logger()->warning("Case review promote scoring failed: LOST_PET_ID='{$lostPet->id}' COUNTERPART='{$counterpart->id}' ERROR='{$e->getMessage()}'");
            [$score, $match] = [0, 0];
        }

        return $model::query()->create([
            'lost_pet_id' => $lostPet->id,
            $column => $counterpart->id,
            'score' => (int) $score,
            'match' => (int) $match,
            'version' => $this->petCompare->getVersion(),
            'distance' => (int) ($distance ?? 0),
        ]);
    }

    private function distance(LostPet $lostPet, FoundPet|SeenPet $counterpart): ?float
    {
        $coordinates = [data_get($lostPet, 'location.lat'), data_get($lostPet, 'location.lng'), data_get($counterpart, 'location.lat'), data_get($counterpart, 'location.lng')];

        if (in_array(null, $coordinates, true)) {
            return null;
        }

        return (float) $this->distanceCalc->calculate(...$coordinates);
    }

    /**
     * Every open spare of the same pair closes together: one decision per pair.
     */
    private function close(CaseReviewSpare $spare, CaseReviewSpareStatus $status, User $moderator): void
    {
        CaseReviewSpare::query()
            ->where('lost_pet_id', $spare->lost_pet_id)
            ->where('kind', $spare->kind)
            ->where('counterpart_id', $spare->counterpart_id)
            ->where('status', CaseReviewSpareStatus::Open)
            ->update([
                'status' => $status,
                'handled_by_user_id' => $moderator->id,
                'handled_at' => now(),
            ]);
    }

    private function alertTeam(CaseReviewSpare $spare): void
    {
        $chatId = config('services.telegram-bot-api.chat_id');

        if (! $chatId || $spare->kind !== PetPostKind::Seen) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)->notify(new UrgentSightingSparedTelegram($spare));
        } catch (Throwable $e) {
            logger()->error('Failed to send urgent spared sighting to telegram.', [
                'spare_id' => $spare->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
