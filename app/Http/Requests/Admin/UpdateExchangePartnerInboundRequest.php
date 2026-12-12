<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * How a partner's pushed cases are handled: published on arrival or held, and
 * where we tell it about coincidences our moderators verified. A blank key
 * keeps the one stored.
 */
class UpdateExchangePartnerInboundRequest extends FormRequest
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
            'auto_publish' => ['required', 'boolean'],
            'outbound_base_url' => ['nullable', 'url:https', 'max:255'],
            'outbound_key' => ['nullable', 'string', 'max:2000'],
            'forget_outbound_key' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'outbound_base_url.url' => 'La dirección va con https y termina en la versión, por ejemplo https://otraplataforma.org/meidam/v1.',
        ];
    }
}
