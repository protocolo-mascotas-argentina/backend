<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UploadCalcoMasterRequest extends FormRequest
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
            'master' => ['required', 'file', 'mimetypes:image/png', 'max:51200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'master.required' => 'Elegí el archivo PNG del maestro.',
            'master.mimetypes' => 'El maestro tiene que ser un PNG.',
            'master.max' => 'El archivo no puede pesar más de 50 MB.',
        ];
    }
}
