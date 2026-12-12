<?php

namespace App\Http\Requests\Admin;

use App\Models\Zone;
use App\Utils\Enums\ZoneType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreZoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Zone::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'required', 'string', 'max:140',
                Rule::unique('zones', 'slug')->ignore($this->route('zone')),
            ],
            'type' => ['required', Rule::in(ZoneType::values())],
            'parent_id' => ['nullable', Rule::exists('zones', 'id')],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.unique' => 'Ya existe una zona con ese nombre.',
        ];
    }

    /**
     * The slug is derived, never typed: it is the key the resolver matches a
     * report location against.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'slug' => Zone::normalizeSlug($this->input('name')),
        ]);
    }
}
