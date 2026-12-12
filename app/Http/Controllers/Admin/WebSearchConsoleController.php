<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\WebSearchable;
use App\Enums\WebSightingStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SearchWebForPetJob;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\WebSearchRun;
use App\Models\WebSearchSchedule;
use App\Models\WebSighting;
use App\Utils\Enums\PostStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * A central control panel for the AI web-search agents. Lets an admin browse the
 * searchable pet posts (lost or found), fire searches manually per intent, and
 * follow up on each schedule's state, latest {@see WebSearchRun} and pending
 * {@see WebSighting} candidates from one screen.
 */
class WebSearchConsoleController extends Controller
{
    /**
     * @var array<string, class-string<LostPet|FoundPet>>
     */
    private const TYPES = [
        'lost' => LostPet::class,
        'found' => FoundPet::class,
    ];

    public function index(Request $request): View
    {
        $this->authorize('manage posts');

        $type = array_key_exists((string) $request->get('type'), self::TYPES)
            ? (string) $request->get('type')
            : 'lost';

        $modelClass = self::TYPES[$type];
        $query = trim((string) $request->get('q', ''));
        $enabled = (bool) config('biz.web_search.enabled');

        $posts = $this->searchablePosts($modelClass, $query);
        $page = $posts->getCollection();

        $latestRuns = $this->latestRuns($modelClass, $page);
        $pendingCandidates = $this->pendingCandidates($page);

        return view('admin.web-search-console.index', [
            'type' => $type,
            'posts' => $posts,
            'rows' => $this->rows($page, $latestRuns, $pendingCandidates, $enabled),
            'query' => $query,
            'stats' => $this->stats(),
            'enabled' => $enabled,
        ]);
    }

    /**
     * Everything each post card needs, resolved here so the view keeps no PHP:
     * the pet behind the post, and one entry per searchable intent carrying its
     * schedule, latest run, pending candidates and the Alpine config that drives
     * the manual controls.
     *
     * @param  Collection<int, LostPet|FoundPet>  $posts
     * @param  Collection<string, WebSearchRun>  $latestRuns
     * @param  Collection<string, int>  $pendingCandidates
     * @return array<int, array<string, mixed>>
     */
    private function rows(Collection $posts, Collection $latestRuns, Collection $pendingCandidates, bool $enabled): array
    {
        return $posts->map(function ($post) use ($latestRuns, $pendingCandidates, $enabled): array {
            $pet = $post->webSearchPet();

            return [
                'post' => $post,
                'pet' => $pet,
                'title' => $pet !== null
                    ? ($pet->name ?: 'Sin nombre').' — MMN'.$pet->id
                    : class_basename($post).' #'.$post->getKey().' (sin mascota)',
                'profileUrl' => $pet !== null ? route('pet.profile', $pet->id) : null,
                'meta' => $this->postMeta($post, $pet),
                'intents' => collect($post->webSearchIntents())
                    ->map(function ($intent) use ($post, $pet, $latestRuns, $pendingCandidates, $enabled): array {
                        $schedule = $post->scheduleFor($intent);

                        return [
                            'intent' => $intent,
                            'schedule' => $schedule,
                            'run' => $latestRuns[$post->getKey().'-'.$intent->value] ?? null,
                            'pending' => $pendingCandidates[($pet?->id).'-'.$intent->value] ?? 0,
                            'candidatesUrl' => route('admin.web-sightings.index', ['intent' => $intent->value]),
                            'config' => $pet === null ? null : [
                                'enabled' => (bool) $schedule->enabled,
                                'frequency' => $schedule->frequency->value,
                                'canRun' => $enabled,
                                'urls' => [
                                    'toggle' => route('admin.pets.web-search.toggle', [$pet, $intent->value]),
                                    'trigger' => route('admin.pets.web-search.trigger', [$pet, $intent->value]),
                                    'frequency' => route('admin.pets.web-search.frequency', [$pet, $intent->value]),
                                ],
                            ],
                        ];
                    })
                    ->all(),
            ];
        })->all();
    }

    /**
     * Species, breed and area of the post, in one line.
     */
    private function postMeta(mixed $post, mixed $pet): string
    {
        if ($pet === null) {
            return '';
        }

        $parts = array_filter([
            $pet->species,
            $pet->breed,
            trim(implode(', ', array_filter([$post->location?->city, $post->location?->state]))),
        ]);

        return implode(' · ', $parts);
    }

    /**
     * Manually dispatch every enabled schedule that is currently due, across both
     * post types, so an admin can force the whole backlog without waiting for the
     * scheduler.
     */
    public function run(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorize('manage posts');

        if (! config('biz.web_search.enabled')) {
            $message = 'La búsqueda web está deshabilitada (biz.web_search.enabled=false).';

            if ($request->wantsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->back()->withErrors(['error' => $message]);
        }

        $spacingMs = max(0, (int) config('biz.web_search.dispatch_spacing_ms', 2000));

        $dispatched = WebSearchSchedule::query()
            ->where('enabled', true)
            ->orderBy('last_run_at')
            ->with('post')
            ->get()
            ->filter(fn (WebSearchSchedule $schedule): bool => $this->isDispatchable($schedule))
            ->values()
            ->each(function (WebSearchSchedule $schedule, int $index) use ($spacingMs, $request): void {
                SearchWebForPetJob::dispatch($schedule->post, $schedule->intent, 'manual', $request->user()?->id)
                    ->onQueue('web-search')
                    ->delay(now()->addMilliseconds($index * $spacingMs));
            })
            ->count();

        activity()
            ->causedBy($request->user())
            ->withProperties(['type' => 'info'])
            ->log("ejecutó manualmente {$dispatched} búsqueda(s) web pendientes desde la consola");

        $message = $dispatched > 0
            ? "Se encolaron {$dispatched} búsqueda(s) web pendientes. Los resultados aparecerán en unos minutos."
            : 'No había búsquedas web pendientes de ejecutar.';

        if ($request->wantsJson()) {
            return response()->json(['message' => $message, 'dispatched' => $dispatched]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * @param  class-string<LostPet|FoundPet>  $modelClass
     * @return LengthAwarePaginator<int, LostPet|FoundPet>
     */
    private function searchablePosts(string $modelClass, string $query): LengthAwarePaginator
    {
        return $modelClass::query()
            ->where('status', PostStatus::ACTIVE->value)
            ->with(['petable', 'location', 'webSearchSchedules'])
            ->when($query !== '', function (Builder $builder) use ($query): void {
                $builder->whereHas('petable', function (Builder $petQuery) use ($query): void {
                    $petQuery->where('name', 'like', '%'.$query.'%')
                        ->orWhere('id', Pet::parseReference($query) ?? 0);
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();
    }

    /**
     * The most recent run per (post, intent) for the posts on the current page.
     *
     * @param  class-string<LostPet|FoundPet>  $modelClass
     * @param  Collection<int, LostPet|FoundPet>  $posts
     * @return Collection<string, WebSearchRun> Keyed by "{postId}-{intent}".
     */
    private function latestRuns(string $modelClass, Collection $posts): Collection
    {
        if ($posts->isEmpty()) {
            return collect();
        }

        return WebSearchRun::query()
            ->where('post_type', (new $modelClass)->getMorphClass())
            ->whereIn('post_id', $posts->modelKeys())
            ->withSum('aiUsages as usage_cost', 'cost')
            ->whereNotNull('intent')
            ->orderByDesc('started_at')
            ->get()
            ->groupBy(fn (WebSearchRun $run): string => $run->post_id.'-'.$run->intent->value)
            ->map(fn (Collection $runs): WebSearchRun => $runs->first());
    }

    /**
     * Pending candidate counts per (pet, intent) for the posts on the page.
     *
     * @param  Collection<int, LostPet|FoundPet>  $posts
     * @return Collection<string, int> Keyed by "{petId}-{intent}".
     */
    private function pendingCandidates(Collection $posts): Collection
    {
        $petIds = $posts->map(fn ($post) => $post->webSearchPet()?->id)->filter()->values();

        if ($petIds->isEmpty()) {
            return collect();
        }

        return WebSighting::query()
            ->select('pet_id', 'intent')
            ->selectRaw('count(*) as aggregate')
            ->where('status', WebSightingStatus::Pending->value)
            ->whereIn('pet_id', $petIds)
            ->whereNotNull('intent')
            ->groupBy('pet_id', 'intent')
            ->get()
            ->mapWithKeys(fn (WebSighting $row): array => [$row->pet_id.'-'.$row->intent->value => (int) $row->aggregate]);
    }

    /**
     * @return array{active_posts: int, enabled: int, due: int, pending: int, runs_today: int}
     */
    private function stats(): array
    {
        $enabledSchedules = WebSearchSchedule::query()->where('enabled', true)->with('post')->get();

        return [
            'active_posts' => LostPet::query()->where('status', PostStatus::ACTIVE->value)->count()
                + FoundPet::query()->where('status', PostStatus::ACTIVE->value)->count(),
            'enabled' => $enabledSchedules->count(),
            'due' => $enabledSchedules->filter(fn (WebSearchSchedule $schedule): bool => $this->isDispatchable($schedule))->count(),
            'pending' => WebSighting::query()->where('status', WebSightingStatus::Pending->value)->count(),
            'runs_today' => WebSearchRun::query()->where('started_at', '>=', now()->startOfDay())->count(),
        ];
    }

    private function isDispatchable(WebSearchSchedule $schedule): bool
    {
        $post = $schedule->post;

        if (! $post instanceof WebSearchable) {
            return false;
        }

        if ($this->postStatus($post) !== PostStatus::ACTIVE->value) {
            return false;
        }

        if (! in_array($schedule->intent, $post->webSearchIntents(), true)) {
            return false;
        }

        return $schedule->isDue();
    }

    private function postStatus(WebSearchable $post): ?string
    {
        $status = $post->status ?? null;

        return $status instanceof PostStatus ? $status->value : $status;
    }
}
