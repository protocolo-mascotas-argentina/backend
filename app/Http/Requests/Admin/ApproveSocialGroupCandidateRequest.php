<?php

namespace App\Http\Requests\Admin;

use App\Utils\Enums\SocialPlatform;
use App\Utils\Enums\Species;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApproveSocialGroupCandidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage social groups');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'nullable|string|max:255',
            'platform' => ['nullable', Rule::enum(SocialPlatform::class)],
            'species' => ['nullable', Rule::enum(Species::class)],
            'rating' => 'nullable|integer|min:1|max:5',
            'area_label' => 'nullable|string|max:255',
            'center_lat' => 'nullable|required_with:center_lng|numeric|between:-90,90',
            'center_lng' => 'nullable|required_with:center_lat|numeric|between:-180,180',
            'radius_km' => 'nullable|integer|min:1|max:500',
            'notes' => 'nullable|string|max:2000',
        ];
    }
}
