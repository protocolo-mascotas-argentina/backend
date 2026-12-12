<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ScheduleInstagramPostsRequest extends FormRequest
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
        return [
            'references' => ['required', 'array', 'min:1', 'max:100'],
            'references.*' => ['required', 'string', 'max:30', 'distinct'],
            'force' => ['sometimes', 'array'],
            'force.*' => ['string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'references.required' => 'Elegí al menos un caso para programar.',
            'references.max' => 'Se pueden programar hasta 100 casos por vez.',
        ];
    }
}
