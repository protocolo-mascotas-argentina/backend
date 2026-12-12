<?php

namespace App\Http\Controllers\Admin;

use App\Filters\UserPresets\UserPresetsRegistry;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AdminUsersController extends Controller
{
    /**
     * Sort keys exposed in the query string mapped to the column they order by.
     * Count columns come from the `withCount` aliases below.
     *
     * @var array<string, string>
     */
    private const SORTABLE_COLUMNS = [
        'id' => 'id',
        'nombre' => 'name',
        'alias' => 'username',
        'email' => 'email',
        'registrado' => 'created_at',
        'ingreso' => 'last_seen',
        'estado' => 'banned_at',
        'aportes' => 'form_submissions_count',
    ];

    /** @var array<int, int> */
    private const PER_PAGE_OPTIONS = [25, 50, 100];

    private const DEFAULT_PER_PAGE = 50;

    public function index(Request $request): View
    {
        $this->authorize('view dashboard');

        $search = $request->filled('search') ? trim((string) $request->query('search')) : null;
        $requestedSort = $this->resolveSort($request);
        $direction = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        $perPage = $this->resolvePerPage($request);

        $query = User::query()->with('roles')->withCount([
            'formSubmissions',
            'lostPets',
            'foundPets',
            'seenPets',
            'lostPets as free_lost_posts_count',
        ]);

        if ($request->filled('preset')) {
            $preset = UserPresetsRegistry::findByKey((string) $request->query('preset'));
            if ($preset) {
                $query = $preset->apply($query, $request);
            }
        }

        if ($search !== null && $search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('id', $search)
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            });
        }

        $sort = $this->applyOrdering($query, $requestedSort, $direction, $request->filled('preset'));

        $users = $query->paginate($perPage)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'currentPreset' => $request->get('preset'),
            'availablePresets' => UserPresetsRegistry::all(),
            'search' => $search,
            'sort' => $sort,
            'direction' => $direction,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'stats' => $this->stats(),
        ]);
    }

    private function resolveSort(Request $request): ?string
    {
        $sort = $request->query('sort');

        if (is_string($sort) && array_key_exists($sort, self::SORTABLE_COLUMNS)) {
            return $sort;
        }

        return null;
    }

    /**
     * An explicit sort always wins and replaces whatever ordering a preset added.
     * Without one, the preset keeps its own ordering and the plain list falls back
     * to newest first. Returns the sort key the table headers should highlight.
     *
     * @param  Builder<User>  $query
     */
    private function applyOrdering(Builder $query, ?string $sort, string $direction, bool $hasPreset): ?string
    {
        if ($sort !== null) {
            $query->reorder(self::SORTABLE_COLUMNS[$sort], $direction)->orderBy('id', 'desc');

            return $sort;
        }

        if ($hasPreset) {
            return null;
        }

        $query->orderBy('created_at', 'desc')->orderBy('id', 'desc');

        return 'registrado';
    }

    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', (string) self::DEFAULT_PER_PAGE);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::DEFAULT_PER_PAGE;
    }

    /**
     * Platform-wide counters shown above the table; they ignore the active filters
     * on purpose so the numbers stay comparable between visits.
     *
     * @return array{total: int, verified: int, banned: int, recent: int}
     */
    private function stats(): array
    {
        return [
            'total' => User::query()->count(),
            'verified' => User::query()->whereNotNull('email_verified_at')->count(),
            'banned' => User::query()->whereNotNull('banned_at')->count(),
            'recent' => User::query()->where('created_at', '>=', now()->subDays(7))->count(),
        ];
    }
}
