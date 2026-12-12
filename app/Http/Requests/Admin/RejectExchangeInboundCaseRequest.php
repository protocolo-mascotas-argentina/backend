<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Turning down a partner case: the reason goes back to the partner on its
 * status endpoint.
 */
class RejectExchangeInboundCaseRequest extends FormRequest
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
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Escribí por qué se rechaza: la plataforma lo va a ver.',
            'reason.min' => 'Escribí por qué se rechaza: la plataforma lo va a ver.',
        ];
    }
}
