<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Comparison\TagIdfMap;
use App\Utils\Enums\TagFacet;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Tags\Tag;

class AdminTagsController extends Controller
{
    public function __construct(private TagIdfMap $tagIdfMap)
    {
        // ...
    }

    public function index(Request $request): View
    {
        $this->authorize('system');

        // The name column holds spatie's JSON translations, so ordering has to
        // happen on the resolved value rather than in SQL.
        $tags = Tag::query()->get()->sortBy('name')->values();

        return view('admin.tags.index', [
            'tags' => $tags,
            'count' => $tags->count(),
            'facets' => $this->facetLabels($tags),
        ]);
    }

    public function create(): View
    {
        $this->authorize('system');

        return view('admin.tags.create', [
            'facets' => TagFacet::selectOptions(),
            'selectedFacet' => TagFacet::Marca->value,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('system');

        $validated = $request->validate($this->rules());

        try {
            Tag::create([
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']),
                'type' => $validated['type'],
            ]);

            $this->tagIdfMap->flush();

            return redirect()->route('admin.tags.index')->with('success', 'Etiqueta creada correctamente.');
        } catch (Exception $e) {
            return redirect()->route('admin.tags.index')->with('error', 'Ocurrió un error al crear la etiqueta.');
        }
    }

    public function edit(Tag $tag): View
    {
        $this->authorize('system');

        return view('admin.tags.edit', [
            'tag' => $tag,
            'facets' => TagFacet::selectOptions(),
            'selectedFacet' => TagFacet::fromType($tag->type)->value,
        ]);
    }

    public function update(Request $request, Tag $tag): RedirectResponse
    {
        $this->authorize('system');

        $validated = $request->validate($this->rules());

        try {
            $tag->update([
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']),
                'type' => $validated['type'],
            ]);

            $this->tagIdfMap->flush();

            return redirect()->route('admin.tags.index')->with('success', 'Etiqueta actualizada correctamente.');
        } catch (Exception $e) {
            return redirect()->route('admin.tags.index')->with('error', 'Ocurrió un error al actualizar la etiqueta.');
        }
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $this->authorize('system');

        try {
            $tag->delete();

            $this->tagIdfMap->flush();

            return redirect()->route('admin.tags.index')->with('success', 'Etiqueta eliminada correctamente.');
        } catch (Exception $e) {
            return redirect()->route('admin.tags.index')->with('error', 'Ocurrió un error al eliminar la etiqueta.');
        }
    }

    /**
     * The facet label of each tag, keyed by tag id, so the table can print it
     * without resolving the enum itself.
     *
     * @param  Collection<int, Tag>  $tags
     * @return array<int, string>
     */
    private function facetLabels(Collection $tags): array
    {
        return $tags
            ->mapWithKeys(fn (Tag $tag): array => [
                $tag->id => TagFacet::fromType($tag->type)->label(),
            ])
            ->all();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(TagFacet::values())],
        ];
    }
}
