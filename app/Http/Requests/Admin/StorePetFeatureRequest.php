<?php

namespace App\Http\Requests\Admin;

use App\Enums\PetFeatureRegion;
use App\Enums\PetFeatureSide;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePetFeatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage pet features') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'region' => ['required', Rule::enum(PetFeatureRegion::class)],
            'side' => ['nullable', Rule::enum(PetFeatureSide::class)],
            'text' => ['required', 'string', 'min:3', 'max:160'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'region' => 'zona',
            'side' => 'lado',
            'text' => 'seña',
        ];
    }
}
