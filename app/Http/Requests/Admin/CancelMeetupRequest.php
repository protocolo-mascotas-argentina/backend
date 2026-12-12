<?php

namespace App\Http\Requests\Admin;

use App\Models\Meetup;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CancelMeetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', Meetup::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cancellation_reason.max' => 'El motivo no puede superar los 500 caracteres.',
        ];
    }
}
