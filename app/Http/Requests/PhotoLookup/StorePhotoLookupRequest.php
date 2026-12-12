<?php

namespace App\Http\Requests\PhotoLookup;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A logged-in search: the guest draft fields plus the photos themselves.
 */
class StorePhotoLookupRequest extends DraftPhotoLookupRequest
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
        $maxKilobytes = (int) config('biz.photo_lookup.max_image_mb', 8) * 1024;

        return [
            ...parent::rules(),
            'images' => ['required', 'array', 'min:1', 'max:'.(int) config('biz.photo_lookup.max_images', 3)],
            'images.*' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:'.$maxKilobytes],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxImages = (int) config('biz.photo_lookup.max_images', 3);

        return [
            ...parent::messages(),
            'images.required' => 'Subí al menos una foto de la mascota.',
            'images.min' => 'Subí al menos una foto de la mascota.',
            'images.max' => "Podés subir hasta {$maxImages} fotos.",
            'images.*.image' => 'Cada archivo tiene que ser una foto.',
            'images.*.mimes' => 'Las fotos tienen que ser JPG, PNG o WEBP.',
            'images.*.max' => 'Cada foto puede pesar hasta '.config('biz.photo_lookup.max_image_mb', 8).'MB.',
        ];
    }
}
