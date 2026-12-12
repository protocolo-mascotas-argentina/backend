<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class StoreLocalNetworkInvitesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage local networks');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'integer|exists:users,id',
            'emails' => 'nullable|array',
            'emails.*' => 'email',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'emails.*.email' => 'Cada destinatario debe ser un email válido.',
        ];
    }

    protected function passedValidation(): void
    {
        if (empty($this->input('user_ids')) && empty($this->input('emails'))) {
            $this->validator->errors()->add('recipients', 'Debés seleccionar al menos un destinatario.');

            throw new ValidationException($this->validator);
        }
    }
}
