<?php

namespace App\Http\Requests\Admin\Reputation;

use App\Enums\ReputationSignal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReputationEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage reputation') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'signal' => ['required', Rule::in(array_map(fn (ReputationSignal $signal): string => $signal->value, ReputationSignal::manualCases()))],
            'weight' => ['nullable', 'integer', 'min:1', 'max:50'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'permanent' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'signal.in' => 'Elegí una de las señales que registra el equipo.',
            'reason.required' => 'Escribí el motivo: queda en el historial de la cuenta.',
        ];
    }

    public function signal(): ReputationSignal
    {
        return ReputationSignal::from($this->validated('signal'));
    }

    /**
     * Staff type a size; the sign comes from the signal.
     */
    public function signedWeight(): ?int
    {
        $signal = $this->signal();

        if (! $signal->hasCustomWeight()) {
            return null;
        }

        $weight = (int) ($this->validated('weight') ?? abs($signal->defaultWeight()));

        return $signal->isNegative() ? -$weight : $weight;
    }
}
