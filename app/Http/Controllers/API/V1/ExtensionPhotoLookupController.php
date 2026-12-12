<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Requests\API\V1\StoreExtensionPhotoLookupRequest;
use App\Models\PhotoLookup;
use App\Models\User;
use App\Services\Extension\ExtensionAllowance;
use App\Services\PhotoLookup\ExtensionTokens;
use App\Services\PhotoLookup\PhotoLookupQuota;
use App\Services\PhotoLookup\PhotoLookupRefused;
use App\Services\PhotoLookup\PhotoLookupResultCards;
use App\Services\PhotoLookup\StartPhotoLookup;
use App\Services\QuickSearch\QuickSearchAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * "Buscar por foto" for the browser extension: the same search and monthly
 * allowance as the site, reached with a token the account approved at
 * /extension/conectar ({@see ExtensionTokens}).
 */
class ExtensionPhotoLookupController extends ExtensionApiController
{
    public function __construct(
        private PhotoLookupQuota $quota,
    ) {}

    /**
     * Who the extension is connected as, and whether a search can run now.
     */
    public function account(Request $request): JsonResponse
    {
        $user = $this->searcher($request);

        return response()->json([
            'name' => $user->name,
            'verified' => $user->hasVerifiedEmail(),
            'enabled' => (bool) config('biz.photo_similarity.enabled'),
            'remaining' => $this->quota->remaining($user),
            'cost' => ['charged' => false, 'price' => 0, 'balance' => 0],
            'max_images' => (int) config('biz.photo_lookup.max_images', 3),
            'max_image_mb' => (int) config('biz.photo_lookup.max_image_mb', 8),
            'search_url' => route('photo-lookup.create'),
            'post_analysis' => app(QuickSearchAccess::class)->isVisibleTo($user),
            'free_credits' => $this->freeCredits($user),
        ]);
    }

    public function store(StoreExtensionPhotoLookupRequest $request, StartPhotoLookup $starter, PhotoLookupResultCards $cards): JsonResponse
    {
        $user = $this->searcher($request);
        $this->ensureCanSearch($user);

        try {
            $lookup = $starter->start($user, $request->draft(), $request->file('images', []), ExtensionAllowance::KEY);
        } catch (PhotoLookupRefused $refused) {
            return $refused->reason === PhotoLookupRefused::LIMIT_REACHED
                ? response()->json([
                    'message' => $refused->getMessage(),
                    'reason' => $refused->reason,
                    'url' => route('photo-lookup.create'),
                ], 429)
                : response()->json([
                    'message' => $refused->getMessage(),
                    'errors' => ['images' => [$refused->getMessage()]],
                ], 422);
        }

        return response()->json([...$cards->present($lookup), 'free_credits' => $this->freeCredits($user)], 202);
    }

    public function show(Request $request, PhotoLookup $photoLookup, PhotoLookupResultCards $cards): JsonResponse
    {
        $user = $this->searcher($request);

        abort_unless($photoLookup->user_id === $user->getKey(), 404);
        Gate::forUser($user)->authorize('view', $photoLookup);

        return response()->json($cards->present($photoLookup));
    }

    /**
     * "Desconectar" from the extension: forget the token it is using.
     */
    public function disconnect(Request $request): JsonResponse
    {
        $user = $this->searcher($request);

        $user->tokens()
            ->where('name', ExtensionTokens::NAME)
            ->whereKey(data_get($user->currentAccessToken(), 'id'))
            ->delete();

        return response()->json(['disconnected' => true]);
    }

    private function ensureCanSearch(User $user): void
    {
        abort_unless(config('biz.photo_similarity.enabled'), 404, 'La búsqueda por foto no está disponible.');
        $this->ensureVerified($user);
    }
}
