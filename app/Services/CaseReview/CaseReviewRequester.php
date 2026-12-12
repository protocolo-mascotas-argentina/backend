<?php

namespace App\Services\CaseReview;

use App\Enums\CaseReviewRunStatus;
use App\Jobs\BuildCaseReviewJob;
use App\Models\CaseReviewRun;
use App\Models\LostPet;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Starts a new review run for a lost case. A family may ask for one a day;
 * moderators whenever they need. Only one run builds at a time.
 */
class CaseReviewRequester
{
    public function __construct(private readonly CaseReviewAccess $access) {}

    /**
     * When the viewer may ask for the next run, or null if they can now.
     */
    public function nextRequestAt(LostPet $lostPet, User $user): ?Carbon
    {
        if ($this->access->isStaff($user)) {
            return null;
        }

        $last = $lostPet->caseReviewRuns()
            ->where('requested_by_user_id', $user->id)
            ->where('status', '!=', CaseReviewRunStatus::Failed)
            ->latest('id')
            ->value('created_at');

        if ($last === null) {
            return null;
        }

        $next = Carbon::parse($last)->addDay();

        return $next->isFuture() ? $next : null;
    }

    public function isBuilding(LostPet $lostPet): bool
    {
        return $lostPet->caseReviewRuns()->where('status', CaseReviewRunStatus::Building)->exists();
    }

    /**
     * @throws CaseReviewNotBuildable when a run is building or the cooldown is on
     */
    public function request(LostPet $lostPet, User $user): CaseReviewRun
    {
        if ($this->isBuilding($lostPet)) {
            throw new CaseReviewNotBuildable('Ya estamos armando el repaso. En unos minutos lo vas a ver acá.');
        }

        $next = $this->nextRequestAt($lostPet, $user);

        if ($next !== null) {
            throw new CaseReviewNotBuildable('Ya pediste una actualización hoy. La próxima va a estar disponible '.$next->diffForHumans().'.');
        }

        $run = DB::transaction(fn (): CaseReviewRun => CaseReviewRun::create([
            'lost_pet_id' => $lostPet->id,
            'number' => (int) $lostPet->caseReviewRuns()->lockForUpdate()->max('number') + 1,
            'status' => CaseReviewRunStatus::Building,
            'requested_by_user_id' => $user->id,
        ]));

        BuildCaseReviewJob::dispatch($run, spend: true);

        return $run;
    }
}
