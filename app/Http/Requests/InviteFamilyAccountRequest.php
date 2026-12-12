<?php

namespace App\Http\Requests;

use App\Services\Family\PostFamily;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The email of an account to invite into a post's family. Who may invite is
 * decided by {@see PostFamily}, so anyone signed in reaches the controller.
 */
class InviteFamilyAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:190'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Escribí el email de la cuenta que querés sumar.',
            'email.email' => 'Ese email no parece válido.',
            'email.max' => 'Ese email es demasiado largo.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return parent::getRedirectUrl().'#familia';
    }
}
