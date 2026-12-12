<?php

namespace App\Services\Journey;

use App\Enums\DashboardPersona;
use App\Enums\JourneyStepSource;
use App\Enums\JourneyStepStatus;
use App\Models\JourneyProgress;
use App\Models\JourneyStepState;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

/**
 * Reads the journeys across every case, for the people who run the platform.
 *
 * The question this answers is not "how is the platform doing" but "which
 * families are stuck": a case that was given a list of things to do and has not
 * done any of them is a case that needs a person, not another email.
 */
class JourneyOverview
{
    /**
     * A case counts as stalled when it has owed something for this long without
     * a single step being ticked.
     */
    public const STALLED_DAYS = 14;

    /**
     * @param  array{persona?: ?string, state?: ?string, search?: ?string}  $filters
     * @return LengthAwarePaginator<int, JourneyProgress>
     */
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->baseQuery($filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Headline counters for the panel, computed over the same filters so the
     * numbers always describe the list underneath them.
     *
     * @param  array{persona?: ?string, state?: ?string, search?: ?string}  $filters
     * @return array<int, array{label: string, value: string, hint: string, tone: string}>
     */
    public function stats(array $filters = []): array
    {
        $unfiltered = ['persona' => $filters['persona'] ?? null, 'search' => $filters['search'] ?? null];

        $total = $this->baseQuery($unfiltered)->count();
        $stalled = $this->baseQuery($unfiltered + ['state' => 'stalled'])->count();
        $untouched = $this->baseQuery($unfiltered + ['state' => 'untouched'])->count();
        $complete = $this->baseQuery($unfiltered + ['state' => 'complete'])->count();

        return [
            [
                'label' => 'Recorridos activos',
                'value' => (string) $total,
                'hint' => 'casos con publicación vigente',
                'tone' => 'primary',
            ],
            [
                'label' => 'Sin empezar',
                'value' => (string) $untouched,
                'hint' => 'ningún paso marcado todavía',
                'tone' => 'warning',
            ],
            [
                'label' => 'Estancados',
                'value' => (string) $stalled,
                'hint' => 'sin avances hace '.self::STALLED_DAYS.' días o más',
                'tone' => 'error',
            ],
            [
                'label' => 'Al día',
                'value' => (string) $complete,
                'hint' => 'sin pasos pendientes vencidos',
                'tone' => 'success',
            ],
        ];
    }

    /**
     * @param  array{persona?: ?string, state?: ?string, search?: ?string}  $filters
     * @return Builder<JourneyProgress>
     */
    private function baseQuery(array $filters): Builder
    {
        $query = JourneyProgress::query()
            ->with([
                'pet.lostPet.contact', 'pet.foundPet.contact',
                'pet.lostPet.user', 'pet.foundPet.user',
                'states.step',
            ])
            ->withCount([
                'states as done_count' => fn (Builder $q) => $q->where('status', JourneyStepStatus::Done->value),
                'states as open_count' => fn (Builder $q) => $q->whereIn('status', [JourneyStepStatus::Pending->value, JourneyStepStatus::Snoozed->value]),
                'states as overdue_count' => $this->dueStates(...),
                'states as relevant_count' => fn (Builder $q) => $q->where('status', '!=', JourneyStepStatus::Skipped->value),
            ])
            ->whereHas('pet', fn (Builder $q): Builder => $q->whereHas('lostPet', $this->activePost(...))
                ->orWhereHas('foundPet', $this->activePost(...)));

        $persona = DashboardPersona::tryFrom((string) ($filters['persona'] ?? ''));

        if ($persona !== null) {
            $query->where('persona', $persona->value);
        }

        $this->applyState($query, $filters['state'] ?? null);
        $this->applySearch($query, $filters['search'] ?? null);

        return $query->orderByDesc('anchor_at');
    }

    /**
     * @param  Builder<Model>  $query
     */
    private function activePost(Builder $query): void
    {
        $query->where('status', PostStatus::ACTIVE->value);
    }

    /**
     * @param  Builder<JourneyProgress>  $query
     */
    private function applyState(Builder $query, ?string $state): void
    {
        match ($state) {
            'untouched' => $query->whereDoesntHave('states', $this->manuallyDoneStates(...)),
            'stalled' => $query->where(fn (Builder $q): Builder => $q
                ->whereHas('states', $this->longOverdueStates(...))
                ->whereDoesntHave('states', $this->recentlyDoneStates(...))),
            'complete' => $query->whereDoesntHave('states', $this->dueStates(...)),
            default => null,
        };
    }

    /**
     * @param  Builder<JourneyProgress>  $query
     */
    private function applySearch(Builder $query, ?string $search): void
    {
        $search = trim((string) $search);

        if ($search === '') {
            return;
        }

        if (ctype_digit($search)) {
            $query->where('pet_id', (int) $search);

            return;
        }

        $query->whereHas('pet', fn (Builder $q): Builder => $q->where('name', 'like', "%{$search}%"));
    }

    /**
     * @param  Builder<JourneyStepState>  $query
     */
    private function dueStates(Builder $query): void
    {
        $query->due();
    }

    /**
     * Steps a person actually ticked. Auto-detected completions do not count as
     * the family having engaged: the platform noticing an existing poster says
     * nothing about whether anyone is working the case.
     *
     * @param  Builder<JourneyStepState>  $query
     */
    private function manuallyDoneStates(Builder $query): void
    {
        $query->where('status', JourneyStepStatus::Done->value)
            ->where('source', JourneyStepSource::Manual->value);
    }

    /**
     * @param  Builder<JourneyStepState>  $query
     */
    private function longOverdueStates(Builder $query): void
    {
        $query->due()->where('due_at', '<=', $this->stalledBefore());
    }

    /**
     * @param  Builder<JourneyStepState>  $query
     */
    private function recentlyDoneStates(Builder $query): void
    {
        $query->where('status', JourneyStepStatus::Done->value)
            ->where('source', JourneyStepSource::Manual->value)
            ->where('completed_at', '>', $this->stalledBefore());
    }

    private function stalledBefore(): Carbon
    {
        return now()->subDays(self::STALLED_DAYS);
    }

    /**
     * How a single journey is doing, for the row and for the case page.
     *
     * @return array<string, mixed>
     */
    public function summarise(JourneyProgress $progress): array
    {
        $post = $progress->pet?->getCasePost();
        $lastDone = $progress->states
            ->where('status', JourneyStepStatus::Done)
            ->where('source', JourneyStepSource::Manual)
            ->sortByDesc('completed_at')
            ->first();

        $overdue = $progress->states->filter(fn (JourneyStepState $state): bool => $state->isOpen()
            && $state->due_at !== null
            && $state->due_at->isPast()
            && ! $state->isSnoozed());

        return [
            'id' => $progress->id,
            'mmn' => $progress->pet_id,
            'petName' => $progress->pet?->name ?: 'Sin nombre',
            'persona' => $progress->persona,
            'species' => $progress->species,
            'anchorAt' => $progress->anchor_at,
            'daysRunning' => $progress->anchor_at === null ? null : (int) $progress->anchor_at->diffInDays(now()),
            'done' => $progress->doneCount(),
            'total' => $progress->relevantCount(),
            'percent' => $progress->completionPercent(),
            'overdue' => $overdue->count(),
            'lastDoneAt' => $lastDone?->completed_at,
            'lastDoneTitle' => $lastDone?->step?->title,
            'lastEmailedAt' => $progress->states->max('emailed_at'),
            'isStalled' => $this->isStalled($progress, $overdue->count()),
            'contactEmail' => $post?->user?->email ?: $post?->contact?->email,
            'caseUrl' => route('pet.profile', $progress->pet_id),
        ];
    }

    /**
     * Owed something for a fortnight with nothing ticked in that time.
     */
    private function isStalled(JourneyProgress $progress, int $overdueCount): bool
    {
        if ($overdueCount === 0) {
            return false;
        }

        $lastActivity = $progress->states
            ->where('status', JourneyStepStatus::Done)
            ->where('source', JourneyStepSource::Manual)
            ->max('completed_at');

        return $lastActivity === null || $lastActivity->lt($this->stalledBefore());
    }
}
