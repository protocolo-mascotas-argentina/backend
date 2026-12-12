<?php

namespace App\Http\Requests;

use App\Enums\ReviewListDecision;
use App\Utils\Enums\MatchCaseDecisionReason;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReviewListDecisionRequest extends FormRequest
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
            'decision' => ['required', Rule::enum(ReviewListDecision::class)],
            'reason' => [
                Rule::requiredIf(fn (): bool => $this->input('decision') === ReviewListDecision::Discard->value),
                'nullable',
                Rule::enum(MatchCaseDecisionReason::class),
            ],
            'note' => [
                Rule::requiredIf(fn (): bool => $this->input('reason') === MatchCaseDecisionReason::Other->value),
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Elegí una respuesta para esta coincidencia.',
            'reason.required' => 'Contanos por qué no es la misma mascota: nos ayuda a no volver a mostrártela.',
            'note.required' => 'Escribinos brevemente el motivo.',
        ];
    }
}
