<?php

namespace App\Http\Requests;

use App\Models\Gathering;
use App\Utils\Instagram\InstagramHandle;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGatheringInstagramRequest extends FormRequest
{
    public function authorize(): bool
    {
        $gathering = $this->route('gathering');

        return $gathering instanceof Gathering && ($this->user()?->can('manageInstagram', $gathering) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['instagram_handle' => InstagramHandle::normalize($this->input('instagram_handle'))]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['nullable', 'boolean'],
            'instagram_handle' => ['nullable', 'required_if_accepted:enabled', 'string', 'regex:/^[A-Za-z0-9._]{1,30}$/'],
            'center_lat' => ['nullable', 'required_if_accepted:enabled', 'numeric', 'between:-90,90', 'required_with:center_lng'],
            'center_lng' => ['nullable', 'required_if_accepted:enabled', 'numeric', 'between:-180,180', 'required_with:center_lat'],
            'radius_km' => ['nullable', 'required_if_accepted:enabled', 'integer', Rule::in(Gathering::INSTAGRAM_RADII_KM)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'instagram_handle.required_if_accepted' => 'Escribí la cuenta de Instagram de la agrupación.',
            'instagram_handle.regex' => 'La cuenta de Instagram sólo lleva letras, números, puntos y guiones bajos (hasta 30).',
            'center_lat.required_if_accepted' => 'Marcá en el mapa el centro de la zona donde difunden.',
            'center_lng.required_if_accepted' => 'Marcá en el mapa el centro de la zona donde difunden.',
            'radius_km.required_if_accepted' => 'Elegí hasta qué distancia quieren recibir casos.',
            'radius_km.in' => 'Elegí una de las distancias de la lista.',
        ];
    }
}
