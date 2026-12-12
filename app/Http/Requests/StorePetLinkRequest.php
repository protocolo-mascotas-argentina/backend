<?php

namespace App\Http\Requests;

use App\Rules\SafeExternalUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePetLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'max:500', new SafeExternalUrl],
            'name' => ['nullable', 'string', 'max:80'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'url.required' => 'Pegá el enlace que querés agregar.',
            'name.max' => 'El nombre del enlace es demasiado largo.',
        ];
    }
}
