<?php

namespace App\Http\Requests;

use App\Utils\Enums\MatchCaseDecision;
use App\Utils\Enums\MatchCaseDecisionReason;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMatchCaseDecisionRequest extends FormRequest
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
            'decision' => ['required', Rule::in(array_column(MatchCaseDecision::actionable(), 'value'))],
            'reason' => [
                Rule::requiredIf(fn (): bool => $this->input('decision') === MatchCaseDecision::Discard->value),
                'nullable',
                Rule::enum(MatchCaseDecisionReason::class),
            ],
            'note' => [
                Rule::requiredIf(fn (): bool => $this->input('reason') === MatchCaseDecisionReason::Other->value),
                'nullable',
                'string',
                'max:1000',
            ],
            'token' => ['nullable', 'string', 'max:64'],
            'participant_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Elegí qué querés hacer con esta coincidencia.',
            'reason.required' => 'Contanos por qué la descartás: nos ayuda a mejorar las comparaciones.',
            'note.required' => 'Escribinos brevemente el motivo.',
        ];
    }
}
