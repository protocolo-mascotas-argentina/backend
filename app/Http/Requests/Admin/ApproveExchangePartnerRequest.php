<?php

namespace App\Http\Requests\Admin;

use App\Models\ExchangePartner;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Which MEIDAM-AR Intercambio permissions an approved platform gets.
 */
class ApproveExchangePartnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('system') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['string', Rule::in(ExchangePartner::ABILITIES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'abilities.required' => 'Elegí al menos un permiso.',
            'abilities.min' => 'Elegí al menos un permiso.',
            'abilities.*.in' => 'Ese permiso no existe en el protocolo.',
        ];
    }
}
