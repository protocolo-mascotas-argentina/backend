<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminContactsController extends Controller
{
    /**
     * Sort keys exposed in the query string mapped to the column they order by.
     *
     * @var array<string, string>
     */
    private const SORTABLE_COLUMNS = [
        'id' => 'id',
        'nombre' => 'firstname',
        'publicaciones' => 'lost_pets_count',
        'fecha' => 'created_at',
    ];

    /** @var array<int, int> */
    private const PER_PAGE_OPTIONS = [20, 50, 100];

    private const DEFAULT_PER_PAGE = 20;

    /**
     * Fields whose before/after values are recorded in the activity log.
     *
     * @var array<string, string>
     */
    private const AUDITED_FIELDS = [
        'firstname' => 'nombre',
        'lastname' => 'apellido',
        'gender' => 'género',
        'birthdate' => 'fecha de nacimiento',
        'email' => 'email',
        'mobile' => 'teléfono',
        'instagram' => 'Instagram',
        'nin' => 'DNI',
        'job' => 'ocupación',
        'notes' => 'notas',
    ];

    public function index(Request $request): View
    {
        $this->authorize('view pet');

        $search = $request->filled('search') ? trim((string) $request->input('search')) : null;
        $onlyBounced = $request->boolean('bounced');
        $sort = $this->resolveSort($request);
        $direction = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        $perPage = $this->resolvePerPage($request);

        $query = Contact::query()
            ->with('user')
            ->withCount(['lostPets', 'foundPets']);

        if ($search !== null && $search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                    ->orWhere('lastname', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('instagram', 'like', "%{$search}%")
                    ->orWhere('id', $search);
            });
        }

        if ($onlyBounced) {
            $query->whereNotNull('email_bounced_at');
        }

        $contacts = $query
            ->orderBy(self::SORTABLE_COLUMNS[$sort], $direction)
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.contacts.index', [
            'contacts' => $contacts,
            'search' => $search,
            'onlyBounced' => $onlyBounced,
            'sort' => $sort,
            'direction' => $direction,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'stats' => $this->stats(),
        ]);
    }

    public function edit(Contact $contact): View
    {
        $this->authorize('view pet');

        $contact->load(['user', 'lostPets', 'foundPets', 'locations']);

        return view('admin.contacts.edit', [
            'contact' => $contact,
            'bouncedAt' => $this->bouncedAt($contact),
        ]);
    }

    public function update(Request $request, Contact $contact): RedirectResponse
    {
        $this->authorize('system');

        $validated = $request->validate([
            'firstname' => 'required|string|max:255',
            'lastname' => 'nullable|string|max:255',
            'gender' => 'required|in:M,F',
            'email' => 'nullable|email|max:255',
            'mobile' => 'nullable|string|max:255',
            'instagram' => 'nullable|string|max:255',
            'birthdate' => 'nullable|date',
            'nin' => 'nullable|string|max:255',
            'job' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $contact->fill($validated);
        $changes = $this->auditableChanges($contact);
        $contact->save();

        if ($changes !== []) {
            activity()
                ->causedBy(auth()->user())
                ->performedOn($contact)
                ->withProperties(['type' => 'info', 'changes' => $changes])
                ->log('actualizó datos de contacto: '.$this->changeSummary($changes));
        }

        return redirect()
            ->route('admin.contacts.edit', $contact)
            ->with('success', 'Contacto actualizado exitosamente');
    }

    /**
     * Before/after values of the fields the admin actually touched, so the
     * activity log keeps the evidence of who changed which contact detail.
     *
     * @return array<string, array{old: string|null, new: string|null}>
     */
    private function auditableChanges(Contact $contact): array
    {
        $changes = [];

        foreach (array_keys($contact->getDirty()) as $field) {
            if (! array_key_exists($field, self::AUDITED_FIELDS)) {
                continue;
            }

            $changes[$field] = [
                'old' => $this->auditValue($contact->getOriginal($field)),
                'new' => $this->auditValue($contact->getAttribute($field)),
            ];
        }

        return $changes;
    }

    /**
     * Dates arrive as Carbon instances once cast, and the log has to stay JSON
     * friendly, so everything is flattened to a nullable string.
     */
    private function auditValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return $value->format('Y-m-d');
        }

        return (string) $value;
    }

    /**
     * @param  array<string, array{old: string|null, new: string|null}>  $changes
     */
    private function changeSummary(array $changes): string
    {
        $labels = array_map(
            fn (string $field): string => self::AUDITED_FIELDS[$field],
            array_keys($changes)
        );

        return implode(', ', $labels);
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
     * Contact is not cast as a date model, so the bounce timestamp arrives as a
     * plain string and has to be parsed before the view can format it.
     */
    private function bouncedAt(Contact $contact): ?string
    {
        if (! $contact->email_bounced_at) {
            return null;
        }

        return Carbon::parse($contact->email_bounced_at)->format('d/m/Y H:i');
    }

    /**
     * Counters shown above the table; they ignore the active filters on purpose
     * so the numbers stay comparable between visits.
     *
     * @return array{total: int, withUser: int, bounced: int, withPosts: int}
     */
    private function stats(): array
    {
        return [
            'total' => Contact::query()->count(),
            'withUser' => Contact::query()->whereNotNull('user_id')->count(),
            'bounced' => Contact::query()->whereNotNull('email_bounced_at')->count(),
            'withPosts' => Contact::query()
                ->where(fn (Builder $q) => $q->has('lostPets')->orHas('foundPets'))
                ->count(),
        ];
    }
}
