<?php

namespace App\Http\Requests;

use App\Utils\Enums\PhoneReportChannel;
use App\Utils\Enums\PhoneReportReason;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePhoneReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'min:8', 'max:50'],
            'reason' => ['required', Rule::enum(PhoneReportReason::class)],
            'channel' => ['nullable', Rule::enum(PhoneReportChannel::class)],
            'call_date' => ['nullable', 'date', 'before_or_equal:today'],
            'call_time' => ['nullable', 'date_format:H:i'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
            'g-recaptcha-response' => config('recaptcha.enabled') ? 'required|captcha' : '',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required' => 'El número de teléfono es obligatorio.',
            'phone.min' => 'El número de teléfono debe tener al menos 8 caracteres.',
            'reason.required' => 'Debés seleccionar un motivo de reporte.',
            'description.required' => 'La descripción es obligatoria.',
            'description.min' => 'La descripción debe tener al menos 20 caracteres.',
            'call_date.before_or_equal' => 'La fecha no puede ser futura.',
        ];
    }
}
