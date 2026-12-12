<?php

namespace App\Http\Requests\Admin;

use App\Models\ExchangeMatchProposal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A moderator's verdict on a coincidence a partner platform proposed.
 */
class ResolveExchangeMatchProposalRequest extends FormRequest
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
            'status' => ['required', Rule::in([ExchangeMatchProposal::REVIEWED, ExchangeMatchProposal::DISCARDED])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Indicá si la coincidencia quedó revisada o descartada.',
            'status.in' => 'Indicá si la coincidencia quedó revisada o descartada.',
        ];
    }
}
