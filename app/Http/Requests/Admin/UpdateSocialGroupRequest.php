<?php

namespace App\Http\Requests\Admin;

use App\Models\SocialGroup;
use App\Utils\Enums\SocialGroupStatus;
use App\Utils\Enums\SocialPlatform;
use App\Utils\Enums\Species;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSocialGroupRequest extends FormRequest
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
     * Duplicates are checked on the normalized url hash, ignoring this group.
     */
    protected function uniqueUrlRule(): ValidationRule
    {
        $currentId = $this->route('socialGroup')?->id;

        return new class($currentId) implements ValidationRule
        {
            public function __construct(private ?int $currentId) {}

            public function validate(string $attribute, mixed $value, \Closure $fail): void
            {
                $exists = SocialGroup::query()
                    ->withTrashed()
                    ->where('url_hash', SocialGroup::hashUrl((string) $value))
                    ->when($this->currentId !== null, fn ($query) => $query->whereKeyNot($this->currentId))
                    ->exists();

                if ($exists) {
                    $fail('Ese grupo ya está en el directorio.');
                }
            }
        };
    }
}
