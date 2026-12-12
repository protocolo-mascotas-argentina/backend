<?php

namespace App\Services\PhotoLookup;

use App\Models\PhotoLookup;
use App\Utils\Enums\Species;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Turns a photo search into the start of a report: when a lost or found form
 * opens with `?busqueda={id}`, the search photos are staged into the form's
 * upload folder and the sex and description are pre-filled, so the family does
 * not have to repeat what they already told us.
 *
 * Only the searcher's own lookup, for the form's species, with its photos
 * still kept, is honoured; anything else opens a blank form.
 */
class PhotoLookupHandoff
{
    public const QUERY_KEY = 'busqueda';

    /**
     * @return array<int, array{name: string, url: string}> photos staged for the uploader
     */
    public function apply(Request $request, string $eventId, Species $species): array
    {
        $lookup = $this->lookupFor($request, $species);

        if ($lookup === null) {
            return [];
        }

        $request->session()->now('_old_input', array_merge(
            (array) $request->session()->get('_old_input', []),
            array_filter([
                'pet_gender' => $lookup->gender->value,
                'pet_remarks' => $lookup->description,
            ], fn (?string $value): bool => $value !== null && $value !== ''),
        ));

        return $this->stage($lookup, $eventId);
    }

    private function lookupFor(Request $request, Species $species): ?PhotoLookup
    {
        $id = $request->query(self::QUERY_KEY);

        if (! is_numeric($id) || $request->user() === null) {
            return null;
        }

        $lookup = PhotoLookup::query()
            ->whereKey((int) $id)
            ->where('user_id', $request->user()->getKey())
            ->first();

        if ($lookup === null || $lookup->species !== $species) {
            return null;
        }

        return $lookup;
    }

    /**
     * @return array<int, array{name: string, url: string}>
     */
    private function stage(PhotoLookup $lookup, string $eventId): array
    {
        if (! $lookup->hasImages()) {
            return [];
        }

        $source = Storage::disk(PhotoLookup::DISK);
        $target = Storage::disk('public');
        $folder = 'uploads/'.$eventId;
        $staged = [];

        foreach ($lookup->images as $path) {
            if (! $source->exists($path)) {
                continue;
            }

            $name = 'photo_'.bin2hex(random_bytes(16)).'.jpg';
            $target->put($folder.'/'.$name, (string) $source->get($path));

            $staged[] = ['name' => $name, 'url' => $target->url($folder.'/'.$name)];
        }

        return $staged;
    }
}
