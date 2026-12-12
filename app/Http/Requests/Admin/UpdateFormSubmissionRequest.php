<?php

namespace App\Http\Requests\Admin;

use App\Utils\Forms\SubmissionPayloadSchema;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateFormSubmissionRequest extends FormRequest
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
            'mode' => ['required', Rule::in(['fields', 'json'])],

            'payload' => ['required_if:mode,json', 'nullable', 'string'],

            'fields' => ['required_if:mode,fields', 'nullable', 'array'],
            'fields.*' => ['nullable', 'string', 'max:5000'],
            'fields.contact_email' => ['nullable', 'string', 'email', 'max:255'],
            'fields.day' => ['nullable', 'integer', 'between:1,31'],
            'fields.month' => ['nullable', 'integer', 'between:1,12'],
            'fields.year' => ['nullable', 'integer', 'between:1900,2200'],
            'fields.link_facebook' => ['nullable', 'string', 'url', 'max:2000'],
            'fields.link_instagram' => ['nullable', 'string', 'url', 'max:2000'],
            'fields.link_other' => ['nullable', 'string', 'url', 'max:2000'],
        ];
    }

    /**
     * The raw editor is an escape hatch, so the only thing enforced is that
     * what comes back is still a JSON object the processors can read.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('mode') !== 'json') {
                    return;
                }

                $decoded = json_decode((string) $this->input('payload'), true);

                if (! is_array($decoded)) {
                    $validator->errors()->add('payload', 'El JSON no es válido.');
                }
            },
        ];
    }

    /**
     * Only the keys the schema owns are written back; anything else in the
     * request is ignored so a tampered form cannot inject payload keys.
     *
     * @return array<string, string|null>
     */
    public function editableFields(): array
    {
        $submitted = (array) $this->input('fields', []);

        $clean = [];

        foreach (SubmissionPayloadSchema::keys() as $key) {
            if (! array_key_exists($key, $submitted)) {
                continue;
            }

            $value = $submitted[$key];

            $clean[$key] = ($value === null || $value === '') ? null : (string) $value;
        }

        return $clean;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fields.contact_email.email' => 'El email de contacto no es válido.',
            'fields.day.between' => 'El día debe estar entre 1 y 31.',
            'fields.month.between' => 'El mes debe estar entre 1 y 12.',
            'payload.required_if' => 'Pegá el JSON del formulario.',
        ];
    }
}
