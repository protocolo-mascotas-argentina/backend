<?php

namespace App\Http\Requests;

use App\Enums\ReunionReactionKind;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReunionReactionRequest extends FormRequest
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
            'kind' => ['required', Rule::enum(ReunionReactionKind::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kind.required' => 'Elegí una reacción.',
            'kind.enum' => 'Esa reacción no existe.',
        ];
    }

    public function kind(): ReunionReactionKind
    {
        return ReunionReactionKind::from($this->validated('kind'));
    }
}
