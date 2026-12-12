<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PetTriagePatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('edit pet') === true;
    }

    /**
     * @return array<string, string|array<int, string>>
     */
    public function rules(): array
    {
        return [
            'check' => ['required', 'string'],
            'data' => ['required', 'array'],
        ];
    }
}
