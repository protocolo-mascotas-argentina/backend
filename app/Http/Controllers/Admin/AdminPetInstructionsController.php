<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PetInstructionItem;
use App\Models\PetInstructionSet;
use App\Utils\Enums\PostType;
use App\Utils\Enums\Species;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The instructions a family reads before the posting form opens. Operators
 * edit the cards here; bumping the revision is what sends everyone who already
 * accepted back through the step.
 */
class AdminPetInstructionsController extends Controller
{
    public function index(): View
    {
        $this->authorize('system');

        $sets = PetInstructionSet::query()
            ->withCount(['items', 'acceptances'])
            ->orderBy('post_type')
            ->orderBy('species')
            ->get();

        return view('admin.pet-instructions.index', [
            'sets' => $sets,
            'stats' => [
                'total' => $sets->count(),
                'enabled' => $sets->where('enabled', true)->count(),
                'acceptances' => $sets->sum('acceptances_count'),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('system');

        return view('admin.pet-instructions.create', [
            'postTypes' => $this->postTypeOptions(),
            'speciesOptions' => $this->speciesOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('system');

        $validated = $request->validate([
            'post_type' => ['required', 'in:lost,found'],
            'species' => ['required', 'in:D,C,A'],
            'headline' => ['required', 'string', 'max:255'],
            'subheadline' => ['nullable', 'string', 'max:255'],
            'acceptance_label' => ['required', 'string', 'max:255'],
        ], [
            'post_type.required' => 'Elegí si el instructivo es para perdidos o encontrados.',
            'species.required' => 'Elegí la especie.',
            'headline.required' => 'Escribí el título del instructivo.',
            'acceptance_label.required' => 'Escribí el texto de la casilla de aceptación.',
            'items.*.icon.in' => 'Elegí un ícono de la lista.',
        ]);

        if ($this->setExists($validated['post_type'], $validated['species'])) {
            return back()
                ->withInput()
                ->withErrors(['species' => 'Ya existe un instructivo para esa combinación.']);
        }

        $validated['enabled'] = $request->boolean('enabled');

        $set = PetInstructionSet::create($validated);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($set)
            ->withProperties(['type' => 'success'])
            ->log('creó un instructivo previo a publicar');

        return redirect()
            ->route('admin.pet-instructions.edit', $set)
            ->with('success', 'Instructivo creado. Agregá las indicaciones.');
    }

    public function edit(PetInstructionSet $petInstruction): View
    {
        $this->authorize('system');

        $petInstruction->load('items');

        return view('admin.pet-instructions.edit', [
            'set' => $petInstruction,
            'postTypes' => $this->postTypeOptions(),
            'speciesOptions' => $this->speciesOptions(),
        ]);
    }

    public function update(Request $request, PetInstructionSet $petInstruction): RedirectResponse
    {
        $this->authorize('system');

        $validated = $request->validate([
            'headline' => ['required', 'string', 'max:255'],
            'subheadline' => ['nullable', 'string', 'max:255'],
            'acceptance_label' => ['required', 'string', 'max:255'],
            'items' => ['nullable', 'array'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.icon' => ['nullable', 'string', Rule::in(array_keys(PetInstructionItem::ICONS))],
            'items.*.title' => ['nullable', 'string', 'max:255'],
            'items.*.body' => ['nullable', 'string'],
            'items.*.position' => ['nullable', 'integer', 'min:1'],
        ], [
            'headline.required' => 'Escribí el título del instructivo.',
            'acceptance_label.required' => 'Escribí el texto de la casilla de aceptación.',
        ]);

        $petInstruction->update([
            'headline' => $validated['headline'],
            'subheadline' => $validated['subheadline'] ?? null,
            'acceptance_label' => $validated['acceptance_label'],
            'enabled' => $request->boolean('enabled'),
        ]);

        $this->syncItems($petInstruction, $validated['items'] ?? []);

        if ($request->boolean('bump_revision')) {
            $petInstruction->increment('revision');
        }

        activity()
            ->causedBy(auth()->user())
            ->performedOn($petInstruction)
            ->withProperties([
                'type' => 'info',
                'revision' => $petInstruction->revision,
            ])
            ->log('actualizó un instructivo previo a publicar');

        return redirect()
            ->route('admin.pet-instructions.edit', $petInstruction)
            ->with('success', $request->boolean('bump_revision')
                ? 'Instructivo guardado. Todos vuelven a leerlo antes de publicar.'
                : 'Instructivo guardado.');
    }

    public function destroy(PetInstructionSet $petInstruction): RedirectResponse
    {
        $this->authorize('system');

        activity()
            ->causedBy(auth()->user())
            ->performedOn($petInstruction)
            ->withProperties(['type' => 'danger'])
            ->log('eliminó un instructivo previo a publicar');

        $petInstruction->delete();

        return redirect()
            ->route('admin.pet-instructions.index')
            ->with('success', 'Instructivo eliminado.');
    }

    /**
     * Rows come back keyed by the item id, or by a `new-…` key for the ones the
     * operator just added. An empty title is how a row is deleted: there is no
     * separate delete button to miss.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     */
    private function syncItems(PetInstructionSet $set, array $rows): void
    {
        $kept = [];
        $position = 0;

        $ordered = collect($rows)->sortBy(fn (array $row) => (int) ($row['position'] ?? 0))->all();

        foreach ($ordered as $row) {
            $title = trim((string) ($row['title'] ?? ''));
            $body = trim((string) ($row['body'] ?? ''));

            if ($title === '' || $body === '') {
                continue;
            }

            $position++;

            $attributes = [
                'icon' => trim((string) ($row['icon'] ?? '')) ?: null,
                'title' => $title,
                'body' => $body,
                'position' => $position,
                'enabled' => true,
            ];

            $id = (int) ($row['id'] ?? 0);

            /** @var PetInstructionItem|null $item */
            $item = $id > 0 ? $set->items()->whereKey($id)->first() : null;

            if ($item !== null) {
                $item->update($attributes);
            } else {
                /** @var PetInstructionItem $item */
                $item = $set->items()->create($attributes);
            }

            $kept[] = $item->id;
        }

        $set->items()->whereNotIn('id', $kept ?: [0])->delete();
    }

    private function setExists(string $postType, string $species): bool
    {
        return PetInstructionSet::query()
            ->where('post_type', $postType)
            ->where('species', $species)
            ->exists();
    }

    /**
     * @return array<string, string>
     */
    private function postTypeOptions(): array
    {
        return [
            PostType::LOST->value => PostType::LOST->label(),
            PostType::FOUND->value => PostType::FOUND->label(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function speciesOptions(): array
    {
        return [
            Species::DOG->value => 'Caninos',
            Species::CAT->value => 'Felinos',
            Species::ANY->value => 'Todas las especies',
        ];
    }
}
