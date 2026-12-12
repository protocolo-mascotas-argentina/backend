<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\External\DownloadExternalPostImagesJob;
use App\Jobs\External\EnrichExternalPetHuellarJob;
use App\Models\ExternalPost;
use App\Utils\Enums\ExternalPostStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin console for posts imported from external networks (Instagram via Apify):
 * lists them with their pipeline status/errors and allows re-running a stuck or
 * failed import from the start of the per-post pipeline.
 */
class ExternalPostsController extends Controller
{
    /** @var array<int, int> */
    private const PER_PAGE_OPTIONS = [30, 60, 120];

    private const DEFAULT_PER_PAGE = 30;

    public function index(Request $request): View
    {
        $this->authorize('view form submissions');

        $status = ExternalPostStatus::tryFrom((string) $request->get('status', ''));
        $perPage = $this->resolvePerPage($request);

        $posts = ExternalPost::query()
            ->with(['pet', 'postable', 'instagramAccount'])
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->latest('imported_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.external-posts.index', [
            'posts' => $posts,
            'status' => $status,
            'stats' => $this->stats(),
            'stages' => ExternalPostStatus::cases(),
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    public function show(ExternalPost $externalPost): View
    {
        $this->authorize('view form submissions');

        $externalPost->load(['pet', 'postable', 'instagramAccount']);

        return view('admin.external-posts.show', [
            'post' => $externalPost,
            'images' => (array) data_get($externalPost->raw, 'images', []),
            'classificationJson' => $this->prettyJson(data_get($externalPost->raw, 'classification')),
            'rawJson' => $this->prettyJson($externalPost->raw),
        ]);
    }

    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', (string) self::DEFAULT_PER_PAGE);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::DEFAULT_PER_PAGE;
    }

    /**
     * One counter per pipeline stage, plus the total, so the filter tabs can
     * show how much work sits at each step.
     *
     * @return array<string, int>
     */
    private function stats(): array
    {
        $counts = ExternalPost::query()
            ->toBase()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats = ['all' => (int) $counts->sum()];

        foreach (ExternalPostStatus::cases() as $case) {
            $stats[$case->value] = (int) ($counts[$case->value] ?? 0);
        }

        return $stats;
    }

    private function prettyJson(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        return (string) json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function retry(ExternalPost $externalPost): RedirectResponse
    {
        $externalPost->markStatus(ExternalPostStatus::Pending);

        DownloadExternalPostImagesJob::dispatch($externalPost->id);

        return back()->with('success', "Reintento encolado para el posteo #{$externalPost->id}.");
    }

    /**
     * (Re)runs Huellar photo enrichment on an already-processed import, filling
     * the pet's physical attributes (size, colors, coat, tail, collar) without
     * re-running the whole pipeline.
     */
    public function refine(ExternalPost $externalPost): RedirectResponse
    {
        if ($externalPost->pet_id === null) {
            return back()->with('error', "El posteo #{$externalPost->id} todavía no tiene una mascota para refinar.");
        }

        EnrichExternalPetHuellarJob::dispatch($externalPost->id);

        return back()->with('success', "Refinamiento con Huellar encolado para el posteo #{$externalPost->id}.");
    }
}
