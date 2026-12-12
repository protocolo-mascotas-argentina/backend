<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SendInboxMessageRequest extends FormRequest
{
    public const MAX_LENGTH = 2000;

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
            'body' => 'required|string|min:2|max:'.self::MAX_LENGTH,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body.required' => 'Escribí tu mensaje.',
            'body.min' => 'El mensaje es demasiado corto.',
            'body.max' => 'El mensaje no puede superar los '.self::MAX_LENGTH.' caracteres.',
        ];
    }
}
