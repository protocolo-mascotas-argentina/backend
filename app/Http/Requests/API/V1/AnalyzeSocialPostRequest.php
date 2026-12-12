<?php

namespace App\Http\Requests\API\V1;

use App\Services\SocialPosts\SocialPostSearch;
use App\Utils\Enums\Species;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * A social media post the browser extension read: text, group, date and up to
 * a few photos. No author names, profile pictures or comments.
 */
class AnalyzeSocialPostRequest extends FormRequest
{
    public const MAX_TEXT = 5000;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maxKilobytes = (int) config('biz.photo_lookup.max_image_mb', 8) * 1024;

        return [
            'text' => ['nullable', 'string', 'max:'.self::MAX_TEXT],
            'group' => ['nullable', 'string', 'max:200'],
            'posted_on' => ['nullable', 'date_format:Y-m-d'],
            'source_url' => ['nullable', 'string', 'max:1024', 'url:http,https'],
            'species' => ['nullable', Rule::in([Species::DOG->value, Species::CAT->value])],
            'force' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array', 'max:'.(int) config('biz.photo_lookup.max_images', 3)],
            'images.*' => ['file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:'.$maxKilobytes],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'text.max' => 'El texto de la publicación es demasiado largo.',
            'source_url.url' => 'El enlace de la publicación no es válido.',
            'source_url.max' => 'El enlace de la publicación es demasiado largo.',
            'images.max' => 'Mandá como máximo '.config('biz.photo_lookup.max_images', 3).' fotos.',
            'images.*.image' => 'Cada archivo tiene que ser una foto.',
            'images.*.mimes' => 'Las fotos tienen que ser JPG, PNG o WEBP.',
            'images.*.max' => 'Cada foto puede pesar hasta '.config('biz.photo_lookup.max_image_mb', 8).'MB.',
        ];
    }

    public function socialPost(): SocialPostSearch
    {
        return new SocialPostSearch(
            text: (string) $this->input('text', ''),
            group: $this->filled('group') ? (string) $this->input('group') : null,
            postedOn: $this->filled('posted_on') ? (string) $this->input('posted_on') : null,
            sourceUrl: $this->filled('source_url') ? (string) $this->input('source_url') : null,
            species: $this->filled('species') ? (string) $this->input('species') : null,
            images: array_values(array_filter((array) $this->file('images', []), fn ($file): bool => $file instanceof UploadedFile)),
            force: $this->boolean('force'),
        );
    }
}
