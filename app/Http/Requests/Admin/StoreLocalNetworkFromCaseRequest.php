<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreLocalNetworkFromCaseRequest extends FormRequest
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
            'mmn' => 'required|string|max:20',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mmn.required' => 'Ingresá el código del caso (por ejemplo MMN 1234).',
        ];
    }
}
