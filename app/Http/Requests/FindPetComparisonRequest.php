<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FindPetComparisonRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage posts') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mmn1' => ['required', 'integer', 'min:1', 'exists:pets,id', 'different:mmn2'],
            'mmn2' => ['required', 'integer', 'min:1', 'exists:pets,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mmn1.exists' => 'El MMN 1 no corresponde a ningún caso.',
            'mmn2.exists' => 'El MMN 2 no corresponde a ningún caso.',
            'mmn1.different' => 'Ingresá dos MMN distintos.',
        ];
    }
}
