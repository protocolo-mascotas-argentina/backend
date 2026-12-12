<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateApiMonitorSettingsRequest extends FormRequest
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
            'enabled' => ['required', 'boolean'],
            'log_meidam' => ['required', 'boolean'],
            'log_public_api' => ['required', 'boolean'],
            'log_mcp' => ['required', 'boolean'],
            'log_webhooks' => ['required', 'boolean'],
            'retention_days' => ['required', 'integer', 'min:1', 'max:90'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'enabled' => 'registro encendido',
            'log_meidam' => 'MEIDAM-AR',
            'log_public_api' => 'API pública',
            'log_mcp' => 'MCP',
            'log_webhooks' => 'webhooks',
            'retention_days' => 'días de retención',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'retention_days.max' => 'Los pedidos guardan IPs: no más de :max días.',
        ];
    }
}
