<?php

namespace App\Http\Requests\QuickSearch;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What a guest typed before being sent to log in.
 */
class DraftQuickSearchRequest extends FormRequest
{
    public const MIN_LENGTH = 8;

    public const MAX_LENGTH = 500;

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
            'q' => ['required', 'string', 'min:'.self::MIN_LENGTH, 'max:'.self::MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'q.required' => 'Contanos qué pasó para poder buscar.',
            'q.min' => 'Contanos un poco más: qué animal, cómo es y dónde.',
            'q.max' => 'Usá como máximo '.self::MAX_LENGTH.' caracteres.',
        ];
    }

    public function text(): string
    {
        return trim((string) $this->validated('q'));
    }
}
