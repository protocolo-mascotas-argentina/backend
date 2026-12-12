<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PosterTemplate;
use App\Http\Controllers\Controller;
use App\Models\PosterImage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminPosterImagesController extends Controller
{
    /** @var array<int, int> */
    private const PER_PAGE_OPTIONS = [24, 48, 96];

    private const DEFAULT_PER_PAGE = 24;

    public function index(Request $request): View
    {
        $this->authorize('manage orders');

        $search = $request->filled('search') ? trim((string) $request->input('search')) : null;
        $template = PosterTemplate::tryFrom((string) $request->query('template'));
        $perPage = $this->resolvePerPage($request);

        $query = PosterImage::query()->with('user');

        if ($search !== null && $search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder
                    ->where('id', $search)
                    ->orWhere('submission_uuid', 'like', "%{$search}%")
                    ->orWhere('case_key', 'like', "%{$search}%")
                    ->orWhere('payload->name', 'like', "%{$search}%")
                    ->orWhere('payload->zone', 'like', "%{$search}%")
                    ->orWhere('payload->phone', 'like', "%{$search}%");
            });
        }

        if ($template !== null) {
            $query->where('template', $template->value);
        }

        $posters = $query->latest()->paginate($perPage)->withQueryString();

        return view('admin.poster-images.index', [
            'posters' => $posters,
            'search' => $search,
            'currentTemplate' => $template,
            'templates' => PosterTemplate::cases(),
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'stats' => $this->stats(),
        ]);
    }

    public function show(PosterImage $posterImage): View
    {
        $this->authorize('manage orders');

        $posterImage->load('user');

        return view('admin.poster-images.show', [
            'poster' => $posterImage,
            'originalUrl' => $this->originalUrl($posterImage),
        ]);
    }

    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', (string) self::DEFAULT_PER_PAGE);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::DEFAULT_PER_PAGE;
    }

    /**
     * The uploaded photo the poster was built from, resolved against the disk it
     * was stored on. Older records were saved without one.
     */
    private function originalUrl(PosterImage $poster): ?string
    {
        if (blank($poster->original_photo_path)) {
            return null;
        }

        return Storage::disk($poster->disk)->url($poster->original_photo_path);
    }

    /**
     * Counters shown above the table; they ignore the active filters on purpose
     * so the numbers stay comparable between visits.
     *
     * @return array{total: int, recent: int, guests: int}
     */
    private function stats(): array
    {
        return [
            'total' => PosterImage::query()->count(),
            'recent' => PosterImage::query()->where('created_at', '>=', now()->subDays(7))->count(),
            'guests' => PosterImage::query()->whereNull('user_id')->count(),
        ];
    }
}
