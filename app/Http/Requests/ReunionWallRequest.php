<?php

namespace App\Http\Requests;

use App\Utils\Enums\Species;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReunionWallRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'especie' => ['nullable', Rule::in(array_map(fn (Species $species): string => $species->value, Species::concrete()))],
            'provincia' => 'nullable|string|max:100',
            'largas' => 'nullable|boolean',
            'historias' => 'nullable|boolean',
            'page' => 'nullable|integer|min:1',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'especie.in' => 'Elegí perro o gato.',
            'provincia.max' => 'La provincia no es válida.',
        ];
    }

    /**
     * @return array{species: ?string, province: ?string, long: bool, stories: bool}
     */
    public function filters(): array
    {
        return [
            'species' => $this->validated('especie'),
            'province' => $this->validated('provincia'),
            'long' => $this->boolean('largas'),
            'stories' => $this->boolean('historias'),
        ];
    }
}
