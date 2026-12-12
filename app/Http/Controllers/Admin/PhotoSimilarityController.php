<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PhotoSimilarityIndexRequest;
use App\Http\Requests\Admin\TriggerPhotoSimilarityRequest;
use App\Jobs\ScorePostPhotoSimilarityJob;
use App\Models\PetPhotoSimilarityRun;
use App\Services\PhotoSimilarity\PhotoSimilarityReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Moderator view of the shadow photo-to-photo similarity, so its results can be
 * judged against the matching engine before it is ever allowed to affect it.
 */
class PhotoSimilarityController extends Controller
{
    public function index(PhotoSimilarityIndexRequest $request, PhotoSimilarityReport $report): View
    {
        $filters = $request->filters();

        return view('admin.photo-similarity.index', [
            'enabled' => (bool) config('biz.photo_similarity.enabled'),
            'filters' => $filters,
            'stats' => $report->stats(),
            'rows' => $report->paginate($filters, $request->user()),
            'runs' => $report->latestRuns($filters['post']),
        ]);
    }

    /**
     * Queue the calculation for one post on a moderator's request, regardless of
     * its apoyos or status. Photos already embedded are not paid for again.
     */
    public function trigger(TriggerPhotoSimilarityRequest $request): RedirectResponse
    {
        if (! config('biz.photo_similarity.enabled')) {
            return redirect()->back()->with('error', 'La similitud de fotos está deshabilitada.');
        }

        $post = $request->targetPost();

        $run = PetPhotoSimilarityRun::queueFor($post, PetPhotoSimilarityRun::SOURCE_MANUAL, $request->user());

        ScorePostPhotoSimilarityJob::dispatch($post, force: true, source: PetPhotoSimilarityRun::SOURCE_MANUAL, runId: $run->getKey());

        activity()
            ->causedBy($request->user())
            ->performedOn($post)
            ->withProperties(['type' => 'info'])
            ->log('solicitó el cálculo de similitud de fotos');

        return redirect()
            ->route('admin.photo-similarity.index', ['pet' => $post->petable_id, 'sort' => 'recent'])
            ->with('success', 'Cálculo de similitud de fotos en cola para la mascota MMN '.$post->petable_id.'.');
    }
}
