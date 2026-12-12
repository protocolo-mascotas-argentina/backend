<?php

namespace App\Http\Requests\QuickSearch;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * A verified account's search: the text plus an optional photo.
 */
class StoreQuickSearchRequest extends DraftQuickSearchRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'photo' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:'.(int) config('biz.quick_search.max_image_mb', 8) * 1024],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'photo.image' => 'El archivo tiene que ser una foto.',
            'photo.mimes' => 'La foto tiene que ser JPG, PNG o WEBP.',
            'photo.max' => 'La foto puede pesar hasta '.config('biz.quick_search.max_image_mb', 8).'MB.',
        ];
    }

    public function photo(): ?UploadedFile
    {
        $file = $this->file('photo');

        return $file instanceof UploadedFile ? $file : null;
    }
}
