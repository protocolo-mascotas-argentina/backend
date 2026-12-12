<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class PruneBannedUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('system') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('user');

        return [
            'confirm_email' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail) use ($target): void {
                if (Str::lower(trim((string) $value)) !== Str::lower($target->email)) {
                    $fail('El email no coincide con el de la cuenta.');
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'confirm_email.required' => 'Escribí el email de la cuenta para confirmar.',
        ];
    }
}
