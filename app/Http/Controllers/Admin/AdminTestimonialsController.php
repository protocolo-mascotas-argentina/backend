<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminTestimonialsController extends Controller
{
    /**
     * Sort keys exposed in the query string mapped to the column they order by.
     *
     * @var array<string, string>
     */
    private const SORTABLE_COLUMNS = [
        'id' => 'id',
        'persona' => 'person_name',
        'rating' => 'rating',
        'prioridad' => 'priority',
        'fecha' => 'created_at',
    ];

    /**
     * Approval filters mapped to their human readable label.
     *
     * @var array<string, string>
     */
    private const STATUSES = [
        'pending' => 'Pendientes',
        'approved' => 'Aprobados',
    ];

    /** @var array<int, int> */
    private const PER_PAGE_OPTIONS = [20, 50, 100];

    private const DEFAULT_PER_PAGE = 20;

    public function index(Request $request): View
    {
        $this->authorize('view pet');

        $search = $request->filled('search') ? trim((string) $request->input('search')) : null;
        $status = $this->resolveStatus($request);
        $onlyWithConsent = $request->boolean('consent');
        $sort = $this->resolveSort($request);
        $direction = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        $perPage = $this->resolvePerPage($request);

        $query = Testimonial::query();

        match ($status) {
            'pending' => $query->where('approved', false),
            'approved' => $query->where('approved', true),
            default => null,
        };

        if ($onlyWithConsent) {
            $query->where('consent', true);
        }

        if ($search !== null && $search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('person_name', 'like', "%{$search}%")
                    ->orWhere('pet_name', 'like', "%{$search}%")
                    ->orWhere('case_number', 'like', "%{$search}%")
                    ->orWhere('public_message', 'like', "%{$search}%");
            });
        }

        $testimonials = $query
            ->orderBy(self::SORTABLE_COLUMNS[$sort], $direction)
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.testimonials.index', [
            'testimonials' => $testimonials,
            'search' => $search,
            'currentStatus' => $status,
            'availableStatuses' => self::STATUSES,
            'onlyWithConsent' => $onlyWithConsent,
            'sort' => $sort,
            'direction' => $direction,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'stats' => $this->stats(),
        ]);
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

    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', (string) self::DEFAULT_PER_PAGE);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::DEFAULT_PER_PAGE;
    }

    /**
     * Counters shown above the table; they ignore the active filters on purpose
     * so the numbers stay comparable between visits.
     *
     * @return array{total: int, pending: int, approved: int, with_consent: int}
     */
    private function stats(): array
    {
        return [
            'total' => Testimonial::query()->count(),
            'pending' => Testimonial::query()->where('approved', false)->count(),
            'approved' => Testimonial::query()->where('approved', true)->count(),
            'with_consent' => Testimonial::query()->where('consent', true)->count(),
        ];
    }

    public function show(Testimonial $testimonial): View
    {
        $this->authorize('view pet');

        $testimonial->load('reunitedPet');

        return view('admin.testimonials.show', compact('testimonial'));
    }

    public function edit(Testimonial $testimonial): View
    {
        $this->authorize('view pet');

        return view('admin.testimonials.edit', compact('testimonial'));
    }

    public function update(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $this->authorize('edit pet');

        $validated = $request->validate([
            'person_name' => 'required|string|max:255',
            'pet_name' => 'required|string|max:255',
            'case_number' => 'required|string|max:255',
            'rating' => 'required|integer|min:1|max:5',
            'public_message' => 'required|string',
            'private_message' => 'nullable|string',
            'consent' => 'boolean',
            'approved' => 'boolean',
            'priority' => 'required|integer|min:1|max:10',
        ]);

        // Unchecked boxes submit nothing, so both flags are read from the
        // request; otherwise revoking consent or approval silently did nothing.
        $validated['consent'] = $request->boolean('consent');
        $validated['approved'] = $request->boolean('approved');

        $testimonial->update($validated);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($testimonial)
            ->withProperties(['type' => 'info'])
            ->log('actualizó testimonio');

        return redirect()
            ->route('admin.testimonials.edit', $testimonial)
            ->with('success', 'Testimonio actualizado exitosamente');
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $this->authorize('edit pet');

        $testimonial->delete();

        activity()
            ->causedBy(auth()->user())
            ->performedOn($testimonial)
            ->withProperties(['type' => 'warning'])
            ->log('eliminó testimonio');

        return redirect()
            ->route('admin.testimonials.index')
            ->with('success', 'Testimonio eliminado exitosamente');
    }

    public function approve(Testimonial $testimonial): RedirectResponse
    {
        $this->authorize('approve testimonial');

        $testimonial->update(['approved' => true]);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($testimonial)
            ->withProperties(['type' => 'success'])
            ->log('aprobó testimonio');

        return back()->with('success', 'Testimonio aprobado exitosamente');
    }

    public function reject(Testimonial $testimonial): RedirectResponse
    {
        $this->authorize('approve testimonial');

        $testimonial->update(['approved' => false]);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($testimonial)
            ->withProperties(['type' => 'warning'])
            ->log('rechazó testimonio');

        return back()->with('success', 'Testimonio rechazado exitosamente');
    }
}
