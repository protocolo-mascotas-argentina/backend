<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A platform asking for MEIDAM-AR Intercambio access. A person on our team
 * approves it while the protocol is a draft.
 */
class StoreExchangePartnerRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:120'],
            'publisher' => ['required', 'string', 'max:255', 'regex:/^(?=.{4,255}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', Rule::unique('exchange_partners', 'publisher')],
            'contact_email' => ['required', 'email', 'max:255'],
            'purpose' => ['required', 'string', 'min:30', 'max:2000'],
            'terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Decinos cómo se llama la plataforma.',
            'publisher.required' => 'Indicá el dominio de la plataforma.',
            'publisher.regex' => 'El dominio va sin https:// ni barras, en minúsculas. Por ejemplo: miplataforma.org.',
            'publisher.unique' => 'Ese dominio ya pidió acceso. Si es tuyo y no lo ves, escribinos.',
            'contact_email.required' => 'Indicá un correo del equipo técnico.',
            'contact_email.email' => 'El correo no parece válido.',
            'purpose.required' => 'Contanos para qué van a usar los datos.',
            'purpose.min' => 'Contanos un poco más para qué van a usar los datos (al menos 30 caracteres).',
            'terms.accepted' => 'Para pedir acceso tenés que aceptar las obligaciones del protocolo.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['publisher' => mb_strtolower(trim((string) $this->input('publisher')))]);
    }
}
