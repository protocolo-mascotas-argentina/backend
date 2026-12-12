<?php

namespace App\Http\Requests;

use App\Enums\SighterAnswer;
use App\Enums\SighterStillThere;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSighterVerdictRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isThisIsIt = $this->input('answer') === SighterAnswer::ThisIsIt->value;

        return [
            'answer' => ['required', Rule::enum(SighterAnswer::class)],
            'shares_contact' => ['sometimes', 'boolean'],
            'phone' => [
                Rule::requiredIf(fn (): bool => $isThisIsIt && $this->boolean('shares_contact') && blank($this->user()?->phone)),
                'nullable', 'string', 'max:32', 'regex:/^\+?[\d\s().-]{8,}$/',
            ],
            'still_there' => ['nullable', Rule::enum(SighterStillThere::class)],
            'can_hold' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required' => 'Dejanos un teléfono para que la familia te pueda llamar.',
            'phone.regex' => 'Escribí sólo el número, con código de área.',
        ];
    }
}
