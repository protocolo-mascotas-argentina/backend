<?php

namespace App\Http\Requests\Admin;

use App\Models\CalcoModel;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApproveCalcoAccessRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage calco downloads') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'models' => ['required', 'array', 'min:1'],
            'models.*' => ['integer', Rule::in(CalcoModel::query()->published()->pluck('id')->all())],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'models.required' => 'Marcá al menos un modelo para aprobar.',
            'models.*.in' => 'Solo se pueden aprobar modelos publicados.',
        ];
    }

    /**
     * @return array<int, int>
     */
    public function modelIds(): array
    {
        return array_values(array_unique(array_map('intval', $this->validated('models'))));
    }
}
