<?php

namespace App\Http\Requests\Exchange;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Parameters of GET /meidam/v1/changes. The partner middleware already decided
 * who may call it.
 */
class ListExchangeChangesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'limit' => ['nullable', 'integer', 'between:1,500'],
            'cursor' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'limit.between' => 'limit admite de 1 a 500.',
        ];
    }
}
