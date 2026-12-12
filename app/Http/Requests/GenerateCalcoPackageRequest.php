<?php

namespace App\Http\Requests;

use App\Services\Calcos\CalcoAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateCalcoPackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasVerifiedEmail() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'models' => ['required', 'array', 'min:1'],
            'models.*' => ['integer', Rule::in(app(CalcoAccess::class)->approvedModels($this->user())->modelKeys())],
            'terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'models.required' => 'Elegí al menos un modelo para el paquete.',
            'models.*.in' => 'Solo podés incluir modelos con acceso aprobado.',
            'terms.accepted' => 'Para generar el paquete tenés que aceptar las condiciones de uso.',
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
