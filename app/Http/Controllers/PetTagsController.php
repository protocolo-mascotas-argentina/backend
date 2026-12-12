<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use App\Services\Comparison\TagIdfMap;
use App\Services\QuickSearch\SearchIndexTriggers;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Spatie\Tags\Tag;

class PetTagsController extends Controller
{
    /**
     * How many tags a single pet may carry.
     */
    private const MAX_TAGS = 20;

    public function __construct(private TagIdfMap $tagIdfMap)
    {
        // ...
    }

    /**
     * Replace the tags on a pet profile.
     *
     * Only tags that already exist may be applied. The vocabulary is managed in
     * the tags admin, so profiles cannot quietly grow near-duplicates of it.
     */
    public function update(Request $request, Pet $pet): JsonResponse
    {
        $this->authorize('update pet tags');

        $vocabulary = $this->vocabulary();

        $request->merge(['tags' => $this->canonicalize($request->input('tags'), $vocabulary)]);

        $validated = $request->validate([
            // Present rather than required: an empty list is how the screen
            // removes the last tag.
            'tags' => ['present', 'array', 'max:'.self::MAX_TAGS],
            'tags.*' => [Rule::in($vocabulary->values()->map(fn (Tag $tag): string => $tag->name)->all())],
        ], [
            'tags.*.in' => 'Solo se pueden aplicar etiquetas ya existentes.',
        ]);

        $tags = $validated['tags'];

        // Synced as models rather than names: a name alone would send spatie
        // looking for an untyped tag and it would create a facet-less duplicate
        // of one the admin already filed.
        $pet->syncTags(
            Collection::make($tags)
                ->map(fn (string $name): Tag => $vocabulary->get(mb_strtolower($name)))
                ->all()
        );

        $this->tagIdfMap->flush();
        SearchIndexTriggers::reindex($pet->getKey());

        activity()
            ->causedBy($request->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info', 'tags' => $tags])
            ->log('actualizó las etiquetas de la mascota');

        return response()->json([
            'message' => 'Etiquetas guardadas',
            'tags' => $tags,
        ]);
    }

    /**
     * Every tag that exists, keyed by its lowercase name so a submission can be
     * matched regardless of how it was typed.
     *
     * @return EloquentCollection<string, Tag>
     */
    private function vocabulary(): EloquentCollection
    {
        return Tag::query()
            ->orderBy('id')
            ->get()
            ->keyBy(fn (Tag $tag): string => mb_strtolower($tag->name));
    }

    /**
     * Trim the submitted list, drop blanks and duplicates, and resolve each
     * entry to the stored spelling of the tag. Unknown entries are kept as they
     * arrived so validation can report them.
     *
     * @param  EloquentCollection<string, Tag>  $vocabulary
     * @return array<int, string>
     */
    private function canonicalize(mixed $tags, EloquentCollection $vocabulary): array
    {
        if (! is_array($tags)) {
            return [];
        }

        return Collection::make($tags)
            ->filter(fn (mixed $tag): bool => is_string($tag) || is_null($tag))
            ->map(fn (?string $tag): string => trim((string) $tag))
            ->filter(fn (string $tag): bool => $tag !== '')
            ->map(fn (string $tag): string => $vocabulary->has(mb_strtolower($tag))
                ? $vocabulary->get(mb_strtolower($tag))->name
                : $tag)
            ->unique()
            ->values()
            ->all();
    }
}
