<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ComparePetPair;
use App\Enums\PhotoSimilarityRunStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FullPhotoSearchRequest;
use App\Http\Requests\Admin\LinkPhotoMatchRequest;
use App\Http\Requests\Admin\TriggerPhotoSimilarityRequest;
use App\Jobs\RunFullPhotoSearchJob;
use App\Models\FoundPet;
use App\Models\PetPhotoSimilarityRun;
use App\Services\PhotoSimilarity\FullPhotoSearch;
use App\Services\PhotoSimilarity\FullPhotoSearchReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * "Búsqueda completa" by photo: one post against every embedded photo, with no
 * species, gender, zone or date filter, so moderators can spot matches the
 * engine missed because of wrong data and link them by hand.
 */
class FullPhotoSearchController extends Controller
{
    public function show(FullPhotoSearchRequest $request, FullPhotoSearch $search, FullPhotoSearchReport $report): View
    {
        $post = $request->targetPost();

        $run = $post === null ? null : PetPhotoSimilarityRun::query()
            ->where('source', PetPhotoSimilarityRun::SOURCE_FULL)
            ->where('post_type', $post->getMorphClass())
            ->where('post_id', $post->getKey())
            ->latest('id')
            ->first();

        return view('admin.photo-similarity.full', [
            'enabled' => (bool) config('biz.photo_similarity.enabled'),
            'reference' => (string) $request->input('pet', ''),
            'seed' => $post === null ? null : $report->seed($post),
            'run' => $run,
            'rows' => $post !== null && $run !== null ? $report->rows($run, $post, $request->user()) : [],
            'unindexed' => $search->unindexedActivePosts(),
            'stalledHint' => PhotoSimilarityRunStatus::Queued->hint(),
            'minScore' => (int) round((float) config('biz.photo_similarity.full_search_min_score', 0.60) * 100),
        ]);
    }

    public function trigger(TriggerPhotoSimilarityRequest $request): RedirectResponse
    {
        if (! config('biz.photo_similarity.enabled')) {
            return redirect()->back()->with('error', 'La similitud de fotos está deshabilitada.');
        }

        $post = $request->targetPost();

        $run = PetPhotoSimilarityRun::queueFor($post, PetPhotoSimilarityRun::SOURCE_FULL, $request->user());

        RunFullPhotoSearchJob::dispatch($post, $run->getKey());

        activity()
            ->causedBy($request->user())
            ->performedOn($post)
            ->withProperties(['type' => 'info'])
            ->log('solicitó una búsqueda completa por foto');

        return redirect()
            ->route('admin.photo-similarity.full', ['pet' => $post->petable_id])
            ->with('success', 'Búsqueda completa por foto en cola para la mascota MMN '.$post->petable_id.'.');
    }

    /**
     * Polled by the page while a run is queued or running.
     */
    public function status(PetPhotoSimilarityRun $run): JsonResponse
    {
        return response()->json([
            'status' => $run->status->value,
            'label' => $run->status->label(),
            'finished' => $run->status->isFinished(),
        ]);
    }

    /**
     * Creates the engine record for a hit (comparison or sighting) with the
     * engine's own score. It never opens a match case: contacts are only
     * exchanged when a moderator promotes it from the comparison page.
     */
    public function link(LinkPhotoMatchRequest $request, ComparePetPair $comparePair): RedirectResponse
    {
        [$lostPet, $counterpart] = $request->pair();

        $record = $counterpart instanceof FoundPet
            ? $comparePair->betweenLostAndFound($lostPet, $counterpart)
            : $comparePair->betweenLostAndSeen($lostPet, $counterpart);

        activity()
            ->causedBy($request->user())
            ->performedOn($record)
            ->withProperties(['type' => 'info', 'lost_pet_id' => $lostPet->getKey(), 'counterpart_pet_id' => $counterpart->petable_id])
            ->log($counterpart instanceof FoundPet
                ? 'vinculó una comparativa desde la búsqueda completa por foto'
                : 'vinculó un avistaje desde la búsqueda completa por foto');

        $message = $counterpart instanceof FoundPet
            ? 'Comparativa creada (motor: '.(int) $record->match.'%). Abrí la comparativa para habilitar el caso.'
            : 'Avistaje vinculado (motor: '.(int) $record->match.'%).';

        return redirect()
            ->route('admin.photo-similarity.full', ['pet' => $request->seedPost()?->petable_id])
            ->with('success', $message);
    }
}
