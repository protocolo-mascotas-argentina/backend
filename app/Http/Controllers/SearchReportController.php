<?php

namespace App\Http\Controllers;

use App\Enums\PetPostAbility;
use App\Jobs\BuildSearchReportJob;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SearchReport;
use App\Services\Dashboard\PostVisitors;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Estado de tu búsqueda": the owner of a lost post sees how the engine
 * has crossed their case so far, and may ask for a fresh build at most once
 * per cooldown. The build itself runs in BuildSearchReportJob. Any signed-in
 * member may replay a built report, read-only.
 */
class SearchReportController extends Controller
{
    public function show(Request $request, Pet $pet, PostVisitors $postVisitors): View
    {
        $lostPet = $this->lostPet($pet);
        $report = $lostPet->searchReport;
        $canManage = $this->canManage($request, $lostPet);

        abort_unless($canManage || $report?->snapshot !== null, 403);

        return view('pets.search-report', [
            'pet' => $pet,
            'lostPet' => $lostPet,
            'report' => $report,
            'canManage' => $canManage,
            'snapshot' => $report?->forPage($canManage),
            'canRequest' => $report?->canBeRequested() ?? true,
            'nextRequestAt' => $report?->nextRequestAt(),
            'visitors' => $postVisitors->forPage($lostPet),
        ]);
    }

    public function store(Request $request, Pet $pet): RedirectResponse
    {
        $lostPet = $this->lostPet($pet);
        abort_unless($this->canManage($request, $lostPet), 403);
        $report = $lostPet->searchReport ?? new SearchReport(['lost_pet_id' => $lostPet->id]);

        if (! $report->canBeRequested()) {
            return redirect()->route('pet.search-report.show', $pet)
                ->with('error', 'Ya pediste una actualización esta semana. La próxima va a estar disponible el '.$report->nextRequestAt()->translatedFormat('j \d\e F').'.');
        }

        $report->fill([
            'requested_at' => now(),
            'requested_by_user_id' => $request->user()->id,
            'build_error' => null,
        ])->save();

        BuildSearchReportJob::dispatch($report);

        activity()
            ->causedBy($request->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info'])
            ->log('pidió el estado de su búsqueda');

        return redirect()->route('pet.search-report.show', $pet);
    }

    private function lostPet(Pet $pet): LostPet
    {
        $lostPet = $pet->lostPet;

        abort_if($lostPet === null, 404);

        return $lostPet;
    }

    /**
     * Only the owner, or staff, may ask for a build or follow one in progress.
     */
    private function canManage(Request $request, LostPet $lostPet): bool
    {
        $user = $request->user();

        return $user->can(PetPostAbility::Manage, $lostPet) || $user->can('system');
    }
}
