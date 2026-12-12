<?php

namespace App\Http\Requests;

use App\Enums\CalcoPrintOutcome;
use App\Models\CalcoPackage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnswerCalcoPackageFollowupRequest extends FormRequest
{
    /**
     * Only the package holder answers for it.
     */
    public function authorize(): bool
    {
        $package = $this->route('calcoPackage');

        return $package instanceof CalcoPackage && $package->user_id === $this->user()?->id;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'print_outcome' => ['required', Rule::enum(CalcoPrintOutcome::class)],
            'printed_quantity' => ['nullable', 'required_if:print_outcome,'.CalcoPrintOutcome::Printed->value, 'integer', 'min:1', 'max:100000'],
            'placed_at' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'print_outcome.required' => 'Contanos si ya las imprimiste.',
            'printed_quantity.required_if' => 'Contanos cuántas imprimiste, aunque sea aproximado.',
        ];
    }
}
