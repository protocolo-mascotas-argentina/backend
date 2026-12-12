<?php

namespace App\Http\Requests\Admin;

use App\Enums\PetPostKind;
use App\Utils\Enums\Species;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchPetFeaturesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view private pet details') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:600'],
            'species' => ['nullable', Rule::in([Species::DOG->value, Species::CAT->value])],
            'kinds' => ['nullable', 'array'],
            'kinds.*' => [Rule::enum(PetPostKind::class)],
            'place' => ['nullable', 'string', 'max:160'],
            'radius_km' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'from' => ['nullable', 'date'],
            'until' => ['nullable', 'date', 'after_or_equal:from'],
            'closed' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'q' => 'señas',
            'species' => 'especie',
            'kinds' => 'tipo de aviso',
            'place' => 'lugar',
            'radius_km' => 'radio',
            'from' => 'desde',
            'until' => 'hasta',
            'closed' => 'incluir cerrados',
        ];
    }
}
