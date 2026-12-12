<?php

namespace App\Http\Requests\Admin;

use App\Services\SocialGroups\SocialGroupSearchScope;
use App\Utils\Enums\Species;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DiscoverSocialGroupsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('discover social groups');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'state' => ['required', 'string', Rule::in(array_keys(config('biz.geo.states')))],
            'city' => 'nullable|string|max:255',
            'neighborhood' => 'nullable|string|max:255',
            'species' => ['nullable', Rule::enum(Species::class)],
            'instructions' => 'nullable|string|max:500',
            'mmn' => 'nullable|integer|exists:pets,id',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'state.required' => 'Elegí la provincia a buscar.',
            'state.in' => 'Elegí una provincia válida.',
            'mmn.exists' => 'El MMN ingresado no corresponde a ningún caso.',
        ];
    }

    public function scope(): SocialGroupSearchScope
    {
        return new SocialGroupSearchScope(
            $this->string('state')->toString(),
            $this->input('city'),
            $this->input('neighborhood'),
            Species::tryFrom((string) $this->input('species')),
            $this->input('instructions'),
        );
    }
}
