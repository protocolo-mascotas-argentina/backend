<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreLocalNetworkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage local networks');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'area_label' => 'nullable|string|max:255',
            'center_lat' => 'required|numeric|between:-90,90',
            'center_lng' => 'required|numeric|between:-180,180',
            'radius_km' => 'required|integer|min:1|max:100',
            'primary_lost_pet_id' => 'nullable|integer|exists:lost_pets,id',
        ];
    }
}
