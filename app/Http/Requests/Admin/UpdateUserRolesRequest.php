<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRolesRequest extends FormRequest
{
    /**
     * Only root hands out roles: granting one is privilege escalation, so the
     * gate stays as narrow as the route that leads here.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('root') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'roles' => ['nullable', 'array'],
            'roles.*' => [
                'string',
                Rule::exists('roles', 'name'),
                Rule::notIn(['root']),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'roles.*.not_in' => 'El rol root sólo se asigna por consola.',
            'roles.*.exists' => 'Alguno de los roles seleccionados no existe.',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function roleNames(): array
    {
        return array_values(array_unique(array_map('strval', (array) $this->input('roles', []))));
    }
}
