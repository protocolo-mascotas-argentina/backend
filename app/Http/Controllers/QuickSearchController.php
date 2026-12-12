<?php

namespace App\Http\Controllers;

use App\Enums\PetPostKind;
use App\Http\Requests\QuickSearch\DraftQuickSearchRequest;
use App\Http\Requests\QuickSearch\RateQuickSearchResultRequest;
use App\Http\Requests\QuickSearch\StoreQuickSearchRequest;
use App\Models\QuickSearch;
use App\Services\QuickSearch\QuickSearchAccess;
use App\Services\QuickSearch\QuickSearchQuota;
use App\Services\QuickSearch\QuickSearchRefused;
use App\Services\QuickSearch\QuickSearchResultCards;
use App\Services\QuickSearch\QuickSearchVocabulary;
use App\Services\QuickSearch\RankOptions;
use App\Services\QuickSearch\SearchFiltersBridge;
use App\Services\QuickSearch\StartQuickSearch;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * "Búsqueda rápida" (beta): the user describes what happened in their own
 * words and gets the posts most likely to be their case, without filters.
 *
 * Guests type and are sent to log in, with the text kept in the session. A
 * verified account has a small daily allowance. Reopening a search, refining
 * it, widening it or repeating a cached text reranks for free.
 */
class QuickSearchController extends Controller
{
    private const DRAFT_KEY = 'quick_search.draft';

    public function __construct(
        private QuickSearchAccess $access,
        private QuickSearchQuota $quota,
    ) {}

    public function create(Request $request): View
    {
        $user = $request->user();
        abort_unless($this->access->isVisibleTo($user), 404);
        $metered = $user !== null;

        return view('quick-search.create', [
            'draft' => $request->session()->get(self::DRAFT_KEY),
            'isGuest' => $user === null,
            'needsVerification' => $user !== null && ! $user->hasVerifiedEmail(),
            'remaining' => $metered ? $this->quota->remaining($user) : null,
            'photosRemaining' => $metered ? $this->quota->photosRemaining($user) : null,
            'dailyLimit' => $this->quota->dailyLimit(),
            'maxImageMb' => (int) config('biz.quick_search.max_image_mb', 8),
            'recent' => $user === null ? collect() : QuickSearch::query()
                ->where('user_id', $user->getKey())
                ->latest()
                ->limit(10)
                ->get(['id', 'query', 'results_count', 'created_at']),
        ]);
    }

    /**
     * The guest's stop: keep the text and send them to log in, coming back to
     * the form afterwards.
     */
    public function draft(DraftQuickSearchRequest $request): RedirectResponse
    {
        abort_unless($this->access->isVisibleTo(null), 404);

        $request->session()->put(self::DRAFT_KEY, $request->text());
        $request->session()->put('url.intended', route('quick-search.create'));

        return redirect()->route('login');
    }

    public function store(StoreQuickSearchRequest $request, StartQuickSearch $starter): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->access->isVisibleTo($user), 404);

        try {
            $search = $starter->start($user, $request->text(), $request->photo());
        } catch (QuickSearchRefused $refused) {
            return redirect()->route('quick-search.create')
                ->withErrors([$refused->field => $refused->getMessage()])
                ->withInput();
        }

        $request->session()->forget(self::DRAFT_KEY);

        return redirect()->route('quick-search.show', $search);
    }

    public function show(
        Request $request,
        QuickSearch $quickSearch,
        QuickSearchResultCards $cards,
        SearchFiltersBridge $bridge,
        QuickSearchVocabulary $vocabulary,
    ): View {
        Gate::authorize('view', $quickSearch);

        $user = $request->user();
        $options = RankOptions::fromRequest($request);
        $parsed = $quickSearch->parsedQuery()->completedWith($quickSearch->image_attributes ?? []);
        $kinds = $options->kinds ?? $parsed->searchedKinds();
        $radius = $quickSearch->radius_km === null ? null : ($options->radiusKm ?? $quickSearch->radius_km);
        $isOwner = $quickSearch->user_id === $user->getKey();

        $results = $cards->for($quickSearch, $options);

        return view('quick-search.show', [
            'search' => $quickSearch,
            'parsed' => $parsed,
            'results' => $results,
            'kinds' => $kinds,
            'radius' => $radius,
            'expanded' => $options->expand,
            'kindToggles' => $this->kindToggles($quickSearch, $kinds, $options),
            'expandUrl' => route('quick-search.show', [$quickSearch, ...$this->query($kinds, $options->radiusKm, true, $options)]),
            'chips' => $this->understood($quickSearch, $vocabulary),
            'bridgeUrl' => $bridge->url($quickSearch, $kinds[0], $radius),
            'isOwner' => $isOwner,
            'remaining' => $isOwner ? $this->quota->remaining($user) : null,
        ]);
    }

    public function rate(RateQuickSearchResultRequest $request, QuickSearch $quickSearch): JsonResponse|RedirectResponse
    {
        $feedback = $quickSearch->feedback ?? [];
        $feedback[$request->resultKey()] = $request->boolean('useful') ? 1 : -1;
        $quickSearch->update(['feedback' => $feedback]);

        if ($request->expectsJson()) {
            return response()->json(['saved' => true]);
        }

        return back();
    }

    /**
     * One link per kind of post that flips it on or off, keeping the rest of
     * the refinements. The last kind standing cannot be switched off.
     *
     * @param  array<int, PetPostKind>  $kinds
     * @return array<int, array{label: string, active: bool, url: ?string}>
     */
    private function kindToggles(QuickSearch $search, array $kinds, RankOptions $options): array
    {
        return array_map(function (PetPostKind $kind) use ($search, $kinds, $options): array {
            $active = in_array($kind, $kinds, true);
            $next = $active
                ? array_values(array_filter($kinds, fn (PetPostKind $other): bool => $other !== $kind))
                : [...$kinds, $kind];

            return [
                'label' => $kind->label(),
                'active' => $active,
                'url' => $next === [] ? null : route('quick-search.show', [$search, ...$this->query($next, $options->radiusKm, $options->expand, $options)]),
            ];
        }, PetPostKind::cases());
    }

    /**
     * @param  array<int, PetPostKind>  $kinds
     * @return array<string, mixed>
     */
    private function query(array $kinds, ?float $radius, bool $expand, RankOptions $options): array
    {
        return array_filter([
            'tipos' => array_map(fn (PetPostKind $kind): string => $kind->value, $kinds),
            'radio' => $radius,
            'ampliar' => $expand ? 1 : null,
            'lat' => $options->viewerLat,
            'lng' => $options->viewerLng,
        ], fn ($value): bool => $value !== null && $value !== []);
    }

    /**
     * What the search understood, as the chips shown above the results.
     *
     * @return array<int, string>
     */
    private function understood(QuickSearch $search, QuickSearchVocabulary $vocabulary): array
    {
        $parsed = $search->parsedQuery();
        $fromPhoto = $search->image_attributes ?? [];

        return array_values(array_filter([
            $vocabulary->species($parsed->species),
            $vocabulary->gender($parsed->gender),
            $parsed->breed,
            $vocabulary->size($parsed->size ?? ($fromPhoto['size'] ?? null)),
            $vocabulary->coatLength($parsed->coatLength ?? ($fromPhoto['coat_length'] ?? null)),
            ...array_map(fn (string $hex): ?string => $vocabulary->color($hex), $parsed->coatColors ?: ($fromPhoto['coat_colors'] ?? [])),
            ...$parsed->marks,
            $parsed->collarColor !== null ? 'collar '.($vocabulary->color($parsed->collarColor) ?? '') : ($parsed->collar === true ? 'con collar' : null),
            $parsed->idtag === true ? 'con chapita' : null,
            $search->place_label,
            $parsed->eventDate?->translatedFormat('j \d\e F'),
        ]));
    }
}
