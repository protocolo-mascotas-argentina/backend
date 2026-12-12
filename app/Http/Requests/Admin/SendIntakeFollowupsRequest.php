<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SendIntakeFollowupsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('system');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'intake_ids' => 'required|array|min:1|max:200',
            'intake_ids.*' => 'integer|distinct',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'intake_ids.required' => 'Elegí al menos una persona.',
            'intake_ids.max' => 'Enviá de a 200 como máximo.',
        ];
    }
}
