<?php

namespace App\Http\Requests;

use App\Enums\PosterTemplate;
use App\Utils\Enums\Gender;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RefinePosterDescriptionRequest extends FormRequest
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
        $maxInput = (int) config('biz.poster_studio.description_max_input', 600);

        return [
            'template' => ['required', Rule::enum(PosterTemplate::class)],
            'description' => ['required', 'string', 'min:3', 'max:'.$maxInput],
            'name' => ['nullable', 'string', 'max:60'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'zone' => ['nullable', 'string', 'max:80'],
            'province' => ['nullable', 'string', 'max:80'],
            'date' => ['nullable', 'date'],
            'has_phone' => ['nullable', 'boolean'],
            'photo_count' => ['nullable', 'integer', 'min:0', 'max:3'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'description.required' => 'Escribí una descripción para poder revisarla.',
            'description.min' => 'La descripción es demasiado corta para revisarla.',
        ];
    }
}
