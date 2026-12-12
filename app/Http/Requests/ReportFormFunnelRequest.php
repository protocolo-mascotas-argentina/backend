<?php

namespace App\Http\Requests;

use App\Enums\FormFunnelStage;
use App\Services\Forms\FormTimingService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A moment of a lost or found form reported by the browser: a step reached,
 * the question that stopped a step, or a draft brought back.
 */
class ReportFormFunnelRequest extends FormRequest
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
        return [
            'event_id' => ['required', 'string', 'max:32'],
            'stage' => ['required', Rule::in(array_map(fn (FormFunnelStage $stage) => $stage->value, FormFunnelStage::reportable()))],
            'step' => ['nullable', 'required_unless:stage,'.FormFunnelStage::Resumed->value, Rule::in(FormTimingService::KNOWN_STEPS)],
            'field' => ['nullable', 'required_if:stage,'.FormFunnelStage::StepBlocked->value, 'string', 'max:64', 'regex:/^[a-z0-9_]+$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'event_id.required' => 'Falta el formulario.',
            'stage.in' => 'Ese momento del formulario no se puede informar.',
            'step.in' => 'Ese paso no existe.',
            'step.required_unless' => 'Falta el paso.',
            'field.required_if' => 'Falta la pregunta que frenó el paso.',
            'field.regex' => 'El nombre de la pregunta no es válido.',
        ];
    }

    public function stage(): FormFunnelStage
    {
        return FormFunnelStage::from($this->validated('stage'));
    }
}
