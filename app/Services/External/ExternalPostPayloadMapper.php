<?php

namespace App\Services\External;

use App\Models\ExternalPost;
use App\Services\Process\ProcessFormSubmission;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Gender;
use App\Utils\Enums\Species;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

/**
 * Translates the AI classification of an {@see ExternalPost} into a
 * form-submission-shaped payload, so the imported post can flow through the same
 * creation helpers ({@see ProcessFormSubmission}) used by
 * user-submitted forms.
 */
class ExternalPostPayloadMapper
{
    /**
     * Build the normalized payload, or null if the post is not a usable pet post.
     *
     * @param  array<string, mixed>  $classification
     * @return array{form_type: string, species: string, post_type: string, request: array<string, mixed>}|null
     */
    public function map(ExternalPost $post, array $classification, string $eventId): ?array
    {
        if (! ($classification['is_pet_post'] ?? false)) {
            return null;
        }

        $species = $this->mapSpecies((string) ($classification['species'] ?? 'UNKNOWN'));
        $formType = $this->mapFormType((string) ($classification['post_type'] ?? 'UNKNOWN'), $species);

        if ($species === null || $formType === null) {
            return null;
        }

        $date = $this->resolveDate($classification, $post);

        $request = [
            'pet_name' => $classification['pet_name'] !== '' ? $classification['pet_name'] : null,
            'pet_gender' => $this->mapGender((string) ($classification['gender'] ?? 'UNKNOWN')),
            'pet_breed' => $classification['breed'] !== '' ? $classification['breed'] : null,
            'pet_breed_id' => null,
            'pet_size' => $this->mapSize((string) ($classification['size'] ?? 'UNKNOWN')),
            'pet_colors' => implode('|', (array) ($classification['colors'] ?? [])),
            'pet_remarks' => $classification['description'] ?? '',
            'pet_age_estimate' => 'U',

            'day' => $date->day,
            'month' => $date->month,
            'year' => $date->year,

            'contact_name' => $post->handle ?? Arr::get($post->raw ?? [], 'ownerUsername'),
            'contact_email' => null,
            'contact_phone' => ($classification['contact_phone'] ?? '') !== '' ? $classification['contact_phone'] : null,
            'contact_instagram' => $this->resolveContactInstagram($classification, $post),

            'location_state' => (string) ($classification['location_state'] ?? ''),
            'location_city' => (string) ($classification['location_city'] ?? ''),
            'location_zone' => (string) ($classification['location_zone'] ?? ''),
            'location_postal_code' => null,
            'location_street' => null,
            'location_number' => null,
            'location_extra' => null,

            'link_facebook' => null,
            'link_instagram' => $post->original_url,
            'link_other' => null,

            'privacy_level' => 1,
            'storytelling' => $classification['description'] ?? null,

            'uploaded_photos' => $this->stagedPhotos($eventId),
        ];

        return [
            'form_type' => $formType->value,
            'species' => $species,
            'post_type' => (string) ($classification['post_type'] ?? 'UNKNOWN'),
            'request' => $request,
        ];
    }

    /**
     * Prefers the contact handle the AI found in the text, falling back to the
     * account that published the post.
     *
     * @param  array<string, mixed>  $classification
     */
    private function resolveContactInstagram(array $classification, ExternalPost $post): ?string
    {
        $extracted = (string) ($classification['contact_instagram'] ?? '');

        if ($extracted !== '') {
            return $extracted;
        }

        return $post->handle ?: (Arr::get($post->raw ?? [], 'ownerUsername') ?: null);
    }

    private function mapSpecies(string $species): ?string
    {
        return match ($species) {
            'DOG' => Species::DOG->value,
            'CAT' => Species::CAT->value,
            default => null,
        };
    }

    private function mapGender(string $gender): string
    {
        return match ($gender) {
            'MALE' => Gender::MALE->value,
            'FEMALE' => Gender::FEMALE->value,
            default => Gender::UNDETERMINED->value,
        };
    }

    private function mapSize(string $size): ?int
    {
        return match ($size) {
            'SMALL' => 2,
            'MEDIUM' => 3,
            'LARGE' => 4,
            default => null,
        };
    }

    private function mapFormType(string $postType, ?string $species): ?FormType
    {
        if ($species === null) {
            return null;
        }

        $isDog = $species === Species::DOG->value;

        return match ($postType) {
            'LOST' => $isDog ? FormType::LOST_DOG : FormType::LOST_CAT,
            'FOUND' => $isDog ? FormType::FOUND_DOG : FormType::FOUND_CAT,
            'SEEN' => $isDog ? FormType::SEEN_DOG : FormType::SEEN_CAT,
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $classification
     */
    private function resolveDate(array $classification, ExternalPost $post): Carbon
    {
        $eventDate = (string) ($classification['event_date'] ?? '');

        if ($eventDate !== '') {
            try {
                return Carbon::parse($eventDate);
            } catch (\Throwable) {
                // fall through to post timestamp
            }
        }

        $timestamp = (string) Arr::get($post->raw ?? [], 'timestamp', '');

        if ($timestamp !== '') {
            try {
                return Carbon::parse($timestamp);
            } catch (\Throwable) {
                // fall through to now
            }
        }

        return Carbon::now();
    }

    /**
     * @return array<int, string>
     */
    private function stagedPhotos(string $eventId): array
    {
        $disk = Storage::disk('public');
        $dir = 'uploads/'.$eventId;

        $files = collect($disk->files($dir))
            ->filter(fn ($f) => (bool) preg_match('/\/photo_[a-f0-9]{32}\.jpg$/', '/'.$f))
            ->map(fn ($f) => basename($f))
            ->sort()
            ->values()
            ->all();

        return $files;
    }
}
