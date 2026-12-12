<?php

namespace App\Actions;

use App\Enums\PosterTemplate;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use Illuminate\Support\Str;

/**
 * Assemble the poster fields for an existing pet case (lost/found/seen).
 *
 * Shared between the Poster Studio prefill endpoint and the one-click
 * background generator so both surfaces map a case to poster fields
 * identically, keeping generated posters consistent over time.
 */
class BuildPosterFieldsFromPet
{
    /**
     * @return array{
     *     template: PosterTemplate,
     *     fields: array<string, mixed>,
     *     photo_urls: array<int, string>,
     *     case_key: string
     * }|null
     */
    public function execute(Pet $pet): ?array
    {
        $post = $pet->getPostModel();

        if ($post === null) {
            return null;
        }

        [$template, $date] = match (true) {
            $post instanceof LostPet => [PosterTemplate::Lost, $post->lost_at],
            $post instanceof FoundPet => [PosterTemplate::Found, $post->found_at],
            $post instanceof SeenPet => [PosterTemplate::Seen, $post->seen_at],
            default => [null, null],
        };

        if ($template === null) {
            return null;
        }

        $location = $post->getAttribute('location');
        $zone = collect([$location?->zone, $location?->city])
            ->filter()
            ->unique()
            ->implode(', ');

        $photoUrls = [];
        if (! $pet->hasInvalidPhoto()) {
            if (method_exists($post, 'getGalleryURLs')) {
                $photoUrls = array_slice($post->getGalleryURLs('optimized'), 0, 3);
            } elseif (method_exists($post, 'getPictureURL')) {
                $photoUrls = array_filter([$post->getPictureURL()]);
            }
        }

        $fields = [
            'name' => $pet->name,
            'gender' => $pet->gender,
            'zone' => $zone !== '' ? $zone : null,
            'province' => $location?->state,
            'date' => $date?->format('Y-m-d'),
            'phone' => $post->getAttribute('contact')?->mobile,
            'description' => $pet->description,
            'tags' => array_values(array_filter($pet->publicTagNames())),
            'mmn' => $pet->id,
        ];

        return [
            'template' => $template,
            'fields' => $fields,
            'photo_urls' => $photoUrls,
            'case_key' => self::caseKey($template, $fields),
        ];
    }

    /**
     * Stable identifier for a poster case, used to group and de-duplicate
     * generations for the same underlying report.
     *
     * @param  array<string, mixed>  $fields
     */
    public static function caseKey(PosterTemplate $template, array $fields): string
    {
        $name = Str::slug((string) ($fields['name'] ?? 'sin-nombre'));
        $zone = Str::slug((string) ($fields['zone'] ?? 'sin-zona'));
        $province = Str::slug((string) ($fields['province'] ?? 'sin-provincia'));
        $date = preg_replace('/[^0-9]/', '', (string) ($fields['date'] ?? '')) ?: now()->format('Ymd');
        $phoneHash = substr(md5((string) ($fields['phone'] ?? '')), 0, 6);

        return Str::limit("{$template->value}-{$name}-{$zone}-{$province}-{$date}-{$phoneHash}", 120, '');
    }
}
