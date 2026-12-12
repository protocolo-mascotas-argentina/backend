<?php

namespace App\Http\Requests\API\V1;

use App\Http\Requests\PhotoLookup\StorePhotoLookupRequest;
use App\Utils\Enums\Gender;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * A search sent by the browser extension: a photo picked from a social media
 * post, where nobody may know the animal's sex yet. It may say which page the
 * photo came from, so the person can find that post again.
 */
class StoreExtensionPhotoLookupRequest extends StorePhotoLookupRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'gender' => ['nullable', Rule::in([Gender::MALE->value, Gender::FEMALE->value, Gender::UNDETERMINED->value])],
            'source_url' => ['nullable', 'string', 'max:1024', 'url:http,https'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'source_url.url' => 'El enlace de la publicación no es válido.',
            'source_url.max' => 'El enlace de la publicación es demasiado largo.',
        ];
    }

    /**
     * @return array{species: string, gender: string, description: ?string, source_url: ?string}
     */
    public function draft(): array
    {
        return [
            ...parent::draft(),
            'gender' => $this->filled('gender') ? (string) $this->input('gender') : Gender::UNDETERMINED->value,
            'source_url' => $this->filled('source_url') ? (string) $this->input('source_url') : null,
        ];
    }
}
