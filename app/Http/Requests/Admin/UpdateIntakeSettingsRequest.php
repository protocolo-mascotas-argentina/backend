<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateIntakeSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('system');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'enabled' => 'required|boolean',
            'grace_days' => 'required|integer|min:0|max:365',
            'sighting_grace_days' => 'required|integer|min:0|max:365',
            'snooze_days' => 'required|integer|min:1|max:90',
            'max_snoozes' => 'required|integer|min:0|max:10',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'enabled' => 'activado',
            'grace_days' => 'días de gracia',
            'sighting_grace_days' => 'días de gracia con avistajes',
            'snooze_days' => 'días por "más tarde"',
            'max_snoozes' => 'cantidad de "más tarde"',
        ];
    }
}
