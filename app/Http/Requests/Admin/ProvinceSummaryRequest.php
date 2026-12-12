<?php

namespace App\Http\Requests\Admin;

use App\Services\Reporting\ProvinceSummaryService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProvinceSummaryRequest extends FormRequest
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
            'tipo' => ['nullable', Rule::in(array_keys(ProvinceSummaryService::TYPES))],
            'provincia' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipo.in' => 'El tipo de publicación no es válido.',
            'provincia.max' => 'La provincia no es válida.',
        ];
    }

    /**
     * @return array{type: string, province: ?string}
     */
    public function filters(): array
    {
        return [
            'type' => (string) $this->validated('tipo', 'all'),
            'province' => filled($this->validated('provincia')) ? (string) $this->validated('provincia') : null,
        ];
    }
}
