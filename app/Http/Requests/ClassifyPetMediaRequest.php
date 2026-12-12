<?php

namespace App\Http\Requests;

use App\Enums\MediaCategory;
use App\Enums\MediaVisibility;
use App\Services\Media\MediaGate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClassifyPetMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(MediaGate::PERMISSION) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::enum(MediaCategory::class)],
            'visibility' => ['required', Rule::enum(MediaVisibility::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category.required' => 'Elegí qué muestra la imagen.',
            'visibility.required' => 'Elegí quién puede verla.',
        ];
    }

    public function category(): MediaCategory
    {
        return MediaCategory::from($this->string('category')->toString());
    }

    public function visibility(): MediaVisibility
    {
        return MediaVisibility::from((int) $this->input('visibility'));
    }
}
