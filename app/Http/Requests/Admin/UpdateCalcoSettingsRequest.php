<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCalcoSettingsRequest extends FormRequest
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
            'approval_days' => ['required', 'integer', 'min:1', 'max:730'],
            'package_days' => ['required', 'integer', 'min:1', 'max:90'],
            'monthly_packages' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'approval_days' => 'días de acceso',
            'package_days' => 'días de descarga',
            'monthly_packages' => 'paquetes por mes',
        ];
    }
}
