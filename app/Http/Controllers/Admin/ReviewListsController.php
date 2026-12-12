<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RespondsToReviewListWorkbench;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreReviewListRequest;
use App\Http\Requests\Admin\UpdateReviewListRequest;
use App\Models\Pet;
use App\Models\ReviewList;
use App\Services\ReviewList\ReviewListComposer;
use App\Services\ReviewList\ReviewListPairResolver;
use App\Services\ReviewList\ReviewListWorkbench;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * The team's workbench for review lists: every holder of "manage lists" sees
 * and edits every list.
 */
class ReviewListsController extends Controller
{
    use RespondsToReviewListWorkbench;

    /**
     * Tabs of the index besides the default one, every list still alive.
     */
    private const STATUSES = ['borradores', 'enviadas', 'vencidas'];

    public function __construct(
        private readonly ReviewListComposer $composer,
        private readonly ReviewListPairResolver $resolver,
        private readonly ReviewListWorkbench $workbench,
    ) {}

    public function index(Request $request): View
    {
        $status = in_array($request->query('estado'), self::STATUSES, true) ? (string) $request->query('estado') : '';
        $search = trim($request->string('buscar')->toString());

        $reviewLists = $this->filtered($status)
            ->when($search !== '', fn ($query) => $query->search($search))
            ->with(['creator', 'focusPet'])
            ->withCount([
                'entries',
                'recipients',
                'responses as answers_count' => fn ($query) => $query->whereNotNull('decision'),
            ])
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.review-lists.index', [
            'reviewLists' => $reviewLists,
            'status' => $status,
            'search' => $search,
            'counts' => collect(['' => null, ...array_fill_keys(self::STATUSES, null)])
                ->map(fn ($unused, string $key): int => $this->filtered($key)->count())
                ->all(),
        ]);
    }

    /**
     * @return Builder<ReviewList>
     */
    private function filtered(string $status): Builder
    {
        return match ($status) {
            'borradores' => ReviewList::query()->alive()->whereNull('sent_at'),
            'enviadas' => ReviewList::query()->alive()->whereNotNull('sent_at'),
            'vencidas' => ReviewList::query()->where('expires_at', '<=', now()),
            default => ReviewList::query()->alive(),
        };
    }

    public function create(Request $request): View
    {
        $focusPet = $request->string('mascota')->toString();
        $pet = $focusPet === '' ? null : Pet::query()->with(['lostPet', 'foundPet', 'seenPet'])->find(Pet::parseReference($focusPet));
        $post = $pet instanceof Pet ? ($pet->lostPet ?? $pet->foundPet ?? $pet->seenPet) : null;
        $petName = trim((string) $post?->getAttribute('pet_name'));

        return view('admin.review-lists.create', [
            'focusPet' => $focusPet,
            'defaultTitle' => $petName !== '' ? "Lista de similitudes para {$petName}" : '',
            'pairs' => $request->string('pares')->toString(),
            'defaultExpiryDays' => (int) config('biz.review_lists.expiry_days', 14),
            'maxExpiryDays' => (int) config('biz.review_lists.max_expiry_days', 30),
        ]);
    }

    public function store(StoreReviewListRequest $request): RedirectResponse
    {
        $reviewList = $this->composer->create($request->listAttributes(), $request->user());

        $errors = [];

        if ($request->filled('pairs')) {
            $resolved = $this->resolver->resolveMany($request->string('pairs')->toString());

            foreach ($resolved['pairs'] as $pair) {
                $this->composer->add($reviewList, $pair, $request->user());
            }

            $errors = $resolved['errors'];
        }

        return redirect()
            ->route('admin.review-lists.show', $reviewList)
            ->with('success', "Creamos la lista {$reviewList->reference()}.")
            ->with('pair_errors', $errors);
    }

    /**
     * One click from a pet's page: a list with the default settings, already
     * holding the pairs the community voted up.
     */
    public function storeForPet(Request $request, Pet $pet): RedirectResponse
    {
        $reviewList = $this->composer->createForPet($pet, $request->user());
        $added = $reviewList->entries()->count();

        return redirect()
            ->route('admin.review-lists.show', $reviewList)
            ->with('success', $added > 0
                ? trans_choice('{1} Creamos la lista :reference con 1 par votado por la comunidad.|[2,*] Creamos la lista :reference con :count pares votados por la comunidad.', $added, ['reference' => $reviewList->reference()])
                : "Creamos la lista {$reviewList->reference()}. Todavía no hay pares con votos a favor: sumalos desde las sugerencias.");
    }

    public function show(ReviewList $reviewList): View
    {
        return view('admin.review-lists.show', $this->workbench->viewData($reviewList));
    }

    public function update(UpdateReviewListRequest $request, ReviewList $reviewList): JsonResponse|RedirectResponse
    {
        $reviewList->update([
            'title' => $request->string('title')->toString(),
            'public_note' => $request->input('public_note'),
            'internal_note' => $request->input('internal_note'),
            'expires_at' => Carbon::parse($request->string('expires_on')->toString())->endOfDay(),
            'guest_view_enabled' => $request->boolean('guest_view_enabled'),
        ]);

        return $this->workbenchResponse($request, $reviewList, 'Guardamos los cambios.');
    }

    public function destroy(Request $request, ReviewList $reviewList): RedirectResponse
    {
        activity()
            ->causedBy($request->user())
            ->withProperties(['type' => 'warning', 'review_list' => $reviewList->reference()])
            ->log('eliminó una lista de revisión');

        $reviewList->delete();

        return redirect()
            ->route('admin.review-lists.index')
            ->with('success', 'Eliminamos la lista.');
    }
}
