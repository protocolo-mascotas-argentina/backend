<?php

namespace App\Http\Requests\Admin;

use App\Models\SocialGroup;
use App\Utils\Enums\SocialGroupStatus;
use App\Utils\Enums\SocialPlatform;
use App\Utils\Enums\Species;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSocialGroupRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'url' => ['required', 'url', 'max:1024', $this->uniqueUrlRule()],
            'platform' => ['required', Rule::enum(SocialPlatform::class)],
            'description' => 'nullable|string|max:2000',
            'species' => ['required', Rule::enum(Species::class)],
            'rating' => 'nullable|integer|min:1|max:5',
            'members_count' => 'nullable|integer|min:0',
            'area_label' => 'nullable|string|max:255',
            'center_lat' => 'nullable|required_with:center_lng|numeric|between:-90,90',
            'center_lng' => 'nullable|required_with:center_lat|numeric|between:-180,180',
            'radius_km' => 'required|integer|min:1|max:500',
            'status' => ['required', Rule::enum(SocialGroupStatus::class)],
            'notes' => 'nullable|string|max:2000',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'url.unique' => 'Ese grupo ya está en el directorio.',
            'center_lat.required_with' => 'Indicá también la latitud del centro de cobertura.',
            'center_lng.required_with' => 'Indicá también la longitud del centro de cobertura.',
        ];
    }

    /**
     * Duplicates are checked on the normalized url hash, not the raw url.
     */
    protected function uniqueUrlRule(): ValidationRule
    {
        return new class implements ValidationRule
        {
            public function validate(string $attribute, mixed $value, \Closure $fail): void
            {
                $exists = SocialGroup::query()
                    ->withTrashed()
                    ->where('url_hash', SocialGroup::hashUrl((string) $value))
                    ->exists();

                if ($exists) {
                    $fail('Ese grupo ya está en el directorio.');
                }
            }
        };
    }
}
