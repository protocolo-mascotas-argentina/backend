<?php

namespace App\Http\Requests;

use App\Models\Pet;
use App\Services\QuickPost\PostCompletion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One card of the "Completá tu publicación" checklist: the answer to a single
 * gap, named in the route.
 */
class CompletePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function gap(): string
    {
        return (string) $this->route('gap');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Pet $pet */
        $pet = $this->route('pet');
        $completion = app(PostCompletion::class);

        return match ($this->gap()) {
            'size' => ['size' => ['required', 'integer', 'between:1,5']],
            'coat_colors' => ['coat_color_1' => ['required', Rule::in($completion->coatPalette($pet))]],
            'coat_length' => ['coat_length' => ['required', 'integer', 'between:0,3']],
            'collar' => [
                'collar_color' => ['required', Rule::in($completion->collarPalette())],
                'collar_description' => ['required', 'string', 'max:255'],
                'idtag' => ['nullable', Rule::in(['Y', 'N', 'U'])],
                'idtag_description' => ['nullable', 'required_if:idtag,Y', 'string', 'max:255'],
            ],
            'age' => ['pet_age_estimate' => ['required', Rule::in(['P', 'Y', 'A', 'M', 'S'])]],
            'breed' => ['breed_id' => ['required', 'integer', Rule::in(array_keys($completion->breedOptions($pet)))]],
            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'size.required' => 'Elegí un tamaño.',
            'coat_color_1.required' => 'Elegí un color.',
            'coat_color_1.in' => 'Elegí uno de los colores.',
            'coat_length.required' => 'Elegí el largo del pelo.',
            'collar_color.required' => 'Elegí el color del collar.',
            'collar_description.required' => 'Describí el collar (material, tachas, hebilla...).',
            'idtag_description.required_if' => 'Escribí lo que dice la chapita.',
            'pet_age_estimate.required' => 'Elegí una edad aproximada.',
            'breed_id.required' => 'Elegí una raza (o «Mestizo»).',
            'breed_id.in' => 'Elegí una raza de la lista.',
        ];
    }
}
