<?php

namespace App\Http\Requests\Admin;

use App\Enums\PetFeatureRegion;
use App\Enums\PetFeatureSide;
use App\Enums\PetFeatureStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Either edits a seña (which confirms it) or only changes its review state.
 */
class UpdatePetFeatureRequest extends FormRequest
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
            'status' => ['required', Rule::enum(PetFeatureStatus::class)->only([PetFeatureStatus::Confirmed, PetFeatureStatus::Rejected])],
            'region' => ['sometimes', 'required', Rule::enum(PetFeatureRegion::class)],
            'side' => ['sometimes', 'nullable', Rule::enum(PetFeatureSide::class)],
            'text' => ['sometimes', 'required', 'string', 'min:3', 'max:160'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => 'estado',
            'region' => 'zona',
            'side' => 'lado',
            'text' => 'seña',
        ];
    }
}
