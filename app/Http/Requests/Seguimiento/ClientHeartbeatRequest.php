<?php

namespace App\Http\Requests\Seguimiento;

use Illuminate\Foundation\Http\FormRequest;

class ClientHeartbeatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_.:-]+$/'],
            'is_installed' => ['nullable', 'boolean'],
            'is_subscribed' => ['nullable', 'boolean'],
            'followed_count' => ['nullable', 'integer', 'min:0', 'max:20'],
            'notifications_enabled' => ['nullable', 'boolean'],
            'platform' => ['nullable', 'string', 'max:40'],
            'app_version' => ['nullable', 'string', 'max:40'],
        ];
    }
}
