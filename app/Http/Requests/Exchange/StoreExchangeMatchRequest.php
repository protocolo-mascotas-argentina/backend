<?php

namespace App\Http\Requests\Exchange;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A MatchProposal, as MEIDAM-AR Intercambio 0.3.0 defines it: our case, the
 * partner's candidate, and what the person who reviewed it saw. The partner
 * middleware already decided who may send it.
 */
class StoreExchangeMatchRequest extends FormRequest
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
            'case' => ['required', 'array'],
            'case.publisher' => ['required', 'string', 'max:255'],
            'case.id' => ['required', 'string', 'max:255'],
            'case.url' => ['required', 'url', 'max:255'],
            'candidate' => ['required', 'array'],
            'candidate.publisher' => ['required', 'string', 'max:255'],
            'candidate.id' => ['required', 'string', 'max:255', 'not_regex:/,/'],
            'candidate.url' => ['required', 'url', 'max:255'],
            'score' => ['nullable', 'integer', 'between:0,100'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'case.required' => 'Falta case: el origen de nuestro caso.',
            'candidate.required' => 'Falta candidate: el origen de tu caso.',
            'case.url.url' => 'case.url no es una URL válida.',
            'candidate.url.url' => 'candidate.url no es una URL válida.',
            'candidate.id.not_regex' => 'candidate.id no puede tener comas.',
            'score.between' => 'score admite de 0 a 100.',
            'note.max' => 'note admite hasta 1000 caracteres.',
        ];
    }
}
