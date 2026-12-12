<?php

namespace App\Http\Requests\Admin;

use App\Models\QuickSightseeing;
use Illuminate\Foundation\Http\FormRequest;

class UpdateQuickSightseeingLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('system') === true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'manual_location' => ['nullable', 'string', 'max:'.QuickSightseeing::MANUAL_LOCATION_MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'manual_location.max' => 'La ubicación manual no puede superar los :max caracteres. Dejá solo la dirección o la zona (ej.: "Av. Argentina y Mario Bravo, Merlo").',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->manual_location)) {
            $this->merge(['manual_location' => trim($this->manual_location)]);
        }
    }
}
