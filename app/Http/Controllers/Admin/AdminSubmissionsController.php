<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Utils\Enums\FormType;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AdminSubmissionsController extends Controller
{
    /**
     * Sort keys exposed in the query string mapped to the column they order by.
     *
     * @var array<string, string>
     */
    private const SORTABLE_COLUMNS = [
        'id' => 'id',
        'tipo' => 'type',
        'fecha' => 'created_at',
        'procesos' => 'process_count',
    ];

    /**
     * Status filters mapped to their human readable label.
     *
     * @var array<string, string>
     */
    private const STATUSES = [
        'pendientes' => 'Pendientes de procesar',
        'procesados' => 'Procesados',
        'sin-estructura' => 'Sin estructura',
        'eliminados' => 'Eliminados',
    ];

    /** @var array<int, int> */
    private const PER_PAGE_OPTIONS = [25, 50, 100];

    private const DEFAULT_PER_PAGE = 50;

    public function index(Request $request): View
    {
        $this->authorize('view form submissions');

        $search = $request->filled('search') ? trim((string) $request->query('search')) : null;
        $type = $this->resolveType($request);
        $status = $this->resolveStatus($request);
        $sort = $this->resolveSort($request);
        $direction = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        $perPage = $this->resolvePerPage($request);

        $query = FormSubmission::query()
            ->withTrashed()
            ->with(['user', 'reportable' => function ($morphTo) {
                $morphTo->morphWith([
                    LostPet::class => ['petable'],
                    FoundPet::class => ['petable'],
                    SeenPet::class => ['petable'],
                ]);
            }]);

        if ($type !== null) {
            $query->where('type', $type->value);
        }

        $this->applyStatus($query, $status);

        if ($search !== null && $search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('id', $search)
                    ->orWhere('event_id', 'like', "%{$search}%")
                    ->orWhere('payload', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $query->orderBy(self::SORTABLE_COLUMNS[$sort], $direction)->orderBy('id', 'desc');

        $formSubmissions = $query->paginate($perPage)->withQueryString();

        return view('admin.submissions.index', [
            'formSubmissions' => $formSubmissions,
            'search' => $search,
            'currentType' => $type?->value,
            'availableTypes' => FormType::cases(),
            'currentStatus' => $status,
            'availableStatuses' => self::STATUSES,
            'sort' => $sort,
            'direction' => $direction,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'stats' => $this->stats(),
        ]);
    }

    private function resolveType(Request $request): ?FormType
    {
        return FormType::tryFrom((string) $request->query('type'));
    }

    private function resolveStatus(Request $request): ?string
    {
        $status = (string) $request->query('status');

        return array_key_exists($status, self::STATUSES) ? $status : null;
    }

    private function resolveSort(Request $request): string
    {
        $sort = $request->query('sort');

        if (is_string($sort) && array_key_exists($sort, self::SORTABLE_COLUMNS)) {
            return $sort;
        }

        return 'fecha';
    }

    /**
     * A submission is "processed" once it points at a post, and "structured"
     * once that post carries a Pet. Deleted ones are hidden from every other
     * filter so the working list only shows live records.
     *
     * @param  Builder<FormSubmission>  $query
     */
    private function applyStatus(Builder $query, ?string $status): void
    {
        if ($status === null) {
            return;
        }

        if ($status === 'eliminados') {
            $query->whereNotNull('deleted_at');

            return;
        }

        $query->whereNull('deleted_at');

        match ($status) {
            'pendientes' => $query->whereNull('reportable_id'),
            'procesados' => $query->whereNotNull('reportable_id'),
            'sin-estructura' => $query->whereHasMorph(
                'reportable',
                [LostPet::class, FoundPet::class, SeenPet::class],
                fn (Builder $reportable) => $reportable->whereNull('petable_id')
            ),
            default => null,
        };
    }

    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', (string) self::DEFAULT_PER_PAGE);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::DEFAULT_PER_PAGE;
    }

    /**
     * Pipeline counters shown above the table; they ignore the active filters
     * on purpose so the numbers stay comparable between visits.
     *
     * @return array{total: int, pending: int, recent: int, deleted: int}
     */
    private function stats(): array
    {
        return [
            'total' => FormSubmission::query()->withTrashed()->count(),
            'pending' => FormSubmission::query()->whereNull('reportable_id')->count(),
            'recent' => FormSubmission::query()->where('created_at', '>=', now()->subDays(7))->count(),
            'deleted' => FormSubmission::query()->onlyTrashed()->count(),
        ];
    }
}
