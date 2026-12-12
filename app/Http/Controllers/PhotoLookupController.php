<?php

namespace App\Http\Controllers;

use App\Enums\PhotoLookupStatus;
use App\Http\Requests\PhotoLookup\DraftPhotoLookupRequest;
use App\Http\Requests\PhotoLookup\StorePhotoLookupRequest;
use App\Models\PhotoLookup;
use App\Services\PhotoLookup\PhotoLookupHandoff;
use App\Services\PhotoLookup\PhotoLookupQuota;
use App\Services\PhotoLookup\PhotoLookupRefused;
use App\Services\PhotoLookup\PhotoLookupResultCards;
use App\Services\PhotoLookup\StartPhotoLookup;
use App\Utils\Enums\Species;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "Buscar por foto" (beta). Shows that a photo search works, and steers the
 * user to report their case.
 *
 * Guests fill the form but nothing is uploaded: what they typed waits in the
 * session while they sign up. A verified account gets a monthly allowance,
 * which is only mentioned once the first one has run.
 */
class PhotoLookupController extends Controller
{
    private const DRAFT_KEY = 'photo_lookup.draft';

    public function __construct(
        private PhotoLookupQuota $quota,
        private StartPhotoLookup $starter,
    ) {}

    public function create(Request $request): View
    {
        abort_unless(config('biz.photo_similarity.enabled'), 404);

        $user = $request->user();

        return view('photo-lookup.create', [
            'draft' => $request->session()->get(self::DRAFT_KEY),
            'isGuest' => $user === null,
            'needsVerification' => $user !== null && ! $user->hasVerifiedEmail(),
            'limitReached' => $user !== null && ! $this->quota->allows($user),
            'maxImages' => (int) config('biz.photo_lookup.max_images', 3),
            'maxImageMb' => (int) config('biz.photo_lookup.max_image_mb', 8),
        ]);
    }

    /**
     * The guest's stop: keep what they typed and send them to sign up, coming
     * back to the form afterwards.
     */
    public function draft(DraftPhotoLookupRequest $request): RedirectResponse
    {
        abort_unless(config('biz.photo_similarity.enabled'), 404);

        $request->session()->put(self::DRAFT_KEY, $request->draft());
        $request->session()->put('url.intended', route('photo-lookup.create'));

        return redirect()->route('register');
    }

    public function store(StorePhotoLookupRequest $request): RedirectResponse
    {
        abort_unless(config('biz.photo_similarity.enabled'), 404);

        $user = $request->user();
        $draft = $request->draft();

        try {
            $lookup = $this->starter->start($user, $draft, $request->file('images', []));
        } catch (PhotoLookupRefused $refused) {
            if ($refused->reason === PhotoLookupRefused::LIMIT_REACHED) {
                return redirect()->route('photo-lookup.create');
            }

            return redirect()->route('photo-lookup.create')
                ->withErrors(['images' => $refused->getMessage()])
                ->withInput();
        }

        $request->session()->forget(self::DRAFT_KEY);

        return redirect()->route('photo-lookup.show', $lookup);
    }

    public function show(Request $request, PhotoLookup $photoLookup, PhotoLookupResultCards $cards): View
    {
        Gate::authorize('view', $photoLookup);

        $user = $request->user();
        $isOwner = $photoLookup->user_id === $user->getKey();

        $results = $photoLookup->status === PhotoLookupStatus::Completed
            ? $cards->for($photoLookup)
            : collect();

        return view('photo-lookup.show', [
            'lookup' => $photoLookup,
            'results' => $results,
            'isOwner' => $isOwner,
            'remaining' => $isOwner ? $this->quota->remaining($user) : null,
            'fewResultsThreshold' => PhotoLookup::fewResultsThreshold(),
        ]);
    }

    public function status(PhotoLookup $photoLookup): JsonResponse
    {
        Gate::authorize('view', $photoLookup);

        return response()->json([
            'status' => $photoLookup->status->value,
            'finished' => $photoLookup->status->isFinished(),
        ]);
    }

    public function image(PhotoLookup $photoLookup, int $index): StreamedResponse
    {
        Gate::authorize('view', $photoLookup);

        $path = $photoLookup->hasImages() ? ($photoLookup->images[$index] ?? null) : null;

        abort_if($path === null || ! Storage::disk(PhotoLookup::DISK)->exists($path), 404);

        return Storage::disk(PhotoLookup::DISK)->response($path, null, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * "Reportá tu caso": open the lost or found form for the search's species,
     * carrying the photos and what the user already told us.
     */
    public function handoff(PhotoLookup $photoLookup, string $kind): RedirectResponse
    {
        Gate::authorize('handoff', $photoLookup);

        $isDog = $photoLookup->species === Species::DOG;

        $route = match ($kind) {
            'perdido' => $isDog ? 'lost-dogs.create' : 'lost-cats.create',
            'encontrado' => $isDog ? 'found-dogs.create' : 'found-cats.create',
            default => abort(404),
        };

        return redirect()->route($route, [PhotoLookupHandoff::QUERY_KEY => $photoLookup->getKey()]);
    }
}
