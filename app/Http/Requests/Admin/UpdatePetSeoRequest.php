<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePetSeoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('generate post seo') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'seo_title' => 'nullable|string|max:60',
            'seo_description' => 'nullable|string|max:155',
            'seo_body' => 'nullable|string|max:1200',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'seo_title.max' => 'El título no puede superar los 60 caracteres.',
            'seo_description.max' => 'La meta descripción no puede superar los 155 caracteres.',
            'seo_body.max' => 'El texto de la página no puede superar los 1200 caracteres.',
        ];
    }
}
