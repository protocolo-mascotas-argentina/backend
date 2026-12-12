<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Whether partners may push found cases, and when the held queue rings Telegram.
 */
class UpdateExchangeInboundSettingsRequest extends FormRequest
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
            'inbound_enabled' => ['required', 'boolean'],
            'backlog_alert' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'backlog_alert.required' => 'Indicá desde cuántos casos retenidos avisamos.',
            'backlog_alert.integer' => 'El aviso va con un número entero.',
            'backlog_alert.min' => 'El aviso va desde 1 caso.',
            'backlog_alert.max' => 'El aviso va hasta 1000 casos.',
        ];
    }
}
