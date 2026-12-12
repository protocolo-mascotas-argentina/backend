<?php

namespace App\Http\Requests;

use App\Enums\CalcoVenueRegistrant;
use App\Enums\CalcoVenueType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCalcoVenueRequest extends FormRequest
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
            'registrant' => ['required', Rule::enum(CalcoVenueRegistrant::class)],
            'name' => ['required', 'string', 'max:160'],
            'type' => ['required', Rule::enum(CalcoVenueType::class)],
            'address' => ['required', 'string', 'max:200'],
            'city' => ['required', 'string', 'max:120'],
            'province' => ['required', 'string', Rule::in(array_keys(config('biz.geo.states')))],
            'social' => ['nullable', 'string', 'max:160'],
            'calco_reference' => ['nullable', 'string', 'max:60'],
            'owner_consent' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'registrant.required' => 'Contanos si sos el responsable del local o quien pegó la calco.',
            'name.required' => 'Escribí el nombre del local.',
            'type.required' => 'Elegí qué tipo de local es.',
            'address.required' => 'Escribí la dirección o una esquina cercana.',
            'city.required' => 'Contanos la localidad.',
            'province.required' => 'Elegí la provincia.',
            'province.in' => 'Elegí una provincia de la lista.',
            'owner_consent.accepted' => 'Solo registramos locales cuyo responsable está de acuerdo con la calco.',
        ];
    }

    /**
     * @return array{registrant: string, name: string, type: string, address: string, city: string, province: string, social: ?string, calco_reference: ?string}
     */
    public function details(): array
    {
        $optional = fn (string $key): ?string => filled($this->validated($key)) ? trim($this->validated($key)) : null;

        return [
            'registrant' => $this->validated('registrant'),
            'name' => trim($this->validated('name')),
            'type' => $this->validated('type'),
            'address' => trim($this->validated('address')),
            'city' => trim($this->validated('city')),
            'province' => $this->validated('province'),
            'social' => $optional('social'),
            'calco_reference' => $optional('calco_reference'),
        ];
    }
}
