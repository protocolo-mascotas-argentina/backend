<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUsernameRequest extends FormRequest
{
    /**
     * Reserved usernames that cannot be used.
     */
    protected array $reservedUsernames = [
        'admin',
        'administrator',
        'root',
        'system',
        'moderator',
        'mod',
        'support',
        'help',
        'api',
        'www',
        'mail',
        'ftp',
        'blog',
        'news',
        'info',
        'contact',
        'about',
        'login',
        'register',
        'logout',
        'profile',
        'dashboard',
        'settings',
        'config',
        'undefined',
        'null',
        'true',
        'false',
        'misionmascota',
        'mascota',
        'perdido',
        'encontrado',
        'avistado',
        'oficial',
        'official',
        'staff',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = auth()->id();

        return [
            'username' => [
                'required',
                'string',
                'min:3',
                'max:30',
                'regex:/^[a-zA-Z0-9][a-zA-Z0-9_-]*[a-zA-Z0-9]$/',
                Rule::unique('users', 'username')->ignore($userId),
                function ($attribute, $value, $fail) {
                    if ($this->isReservedUsername($value)) {
                        $fail('Este nombre de usuario está reservado y no puede ser utilizado.');
                    }

                    if ($this->hasChangedRecently()) {
                        $fail('Solo puedes cambiar tu nombre de usuario una vez cada 30 días.');
                    }

                    if ($this->isCaseInsensitiveDuplicate($value)) {
                        $fail('Este nombre de usuario ya está en uso.');
                    }
                },
            ],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => 'El nombre de usuario es obligatorio.',
            'username.string' => 'El nombre de usuario debe ser una cadena de texto.',
            'username.min' => 'El nombre de usuario debe tener al menos :min caracteres.',
            'username.max' => 'El nombre de usuario no puede tener más de :max caracteres.',
            'username.regex' => 'El nombre de usuario solo puede contener letras, números, guiones y guiones bajos. Debe comenzar y terminar con una letra o número.',
            'username.unique' => 'Este nombre de usuario ya está en uso.',
        ];
    }

    /**
     * Check if the username is reserved.
     */
    protected function isReservedUsername(string $username): bool
    {
        return in_array(strtolower($username), $this->reservedUsernames);
    }

    /**
     * Check if the user has changed their username recently.
     */
    protected function hasChangedRecently(): bool
    {
        $user = auth()->user();

        if (is_null($user->username_changed_at)) {
            return false;
        }

        $daysSinceLastChange = $user->username_changed_at->diffInDays(now());

        return $daysSinceLastChange < 30;
    }

    /**
     * Check if username already exists (case-insensitive).
     */
    protected function isCaseInsensitiveDuplicate(string $username): bool
    {
        $userId = auth()->id();

        return \App\Models\User::whereRaw('LOWER(username) = ?', [strtolower($username)])
            ->where('id', '!=', $userId)
            ->exists();
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'username' => 'nombre de usuario',
        ];
    }
}
