<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMobileAppSettingsRequest extends FormRequest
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
            'accept_submissions' => ['required', 'boolean'],
            'relay_knocks' => ['sometimes', 'boolean'],
            'accept_sightings' => ['sometimes', 'boolean'],
            'review_sightings' => ['sometimes', 'boolean'],
            'sighting_review_hours' => ['sometimes', 'integer', 'min:0', 'max:720'],
            'accept_reports' => ['sometimes', 'boolean'],
            'accept_carries' => ['sometimes', 'boolean'],
            'account_link' => ['sometimes', 'boolean'],
            'accept_stats' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'accept_submissions' => 'recibir casos desde la app',
            'relay_knocks' => 'llevar avisos entre teléfonos',
            'accept_sightings' => 'recibir avistajes desde la app',
            'review_sightings' => 'revisar avistajes de la app antes de mostrarlos',
            'sighting_review_hours' => 'horas de revisión',
            'accept_reports' => 'recibir denuncias desde la app',
            'accept_carries' => 'recibir constancias de la red de teléfonos',
            'account_link' => 'vincular la app a las cuentas',
            'accept_stats' => 'recibir estadísticas de uso de la app',
        ];
    }
}
