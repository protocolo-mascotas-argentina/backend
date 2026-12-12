<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateQuickPostSettingsRequest extends FormRequest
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
            'daily_limit' => ['required', 'integer', 'min:1', 'max:20'],
            'publish_before_verify' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'enabled' => 'publicación rápida encendida',
            'daily_limit' => 'avisos rápidos por día',
            'publish_before_verify' => 'publicar antes de confirmar el e-mail',
        ];
    }
}
