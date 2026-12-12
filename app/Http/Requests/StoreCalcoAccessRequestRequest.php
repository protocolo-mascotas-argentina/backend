<?php

namespace App\Http\Requests;

use App\Enums\CalcoPlacement;
use App\Services\Calcos\CalcoAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCalcoAccessRequestRequest extends FormRequest
{
    /**
     * Verified accounts only; whether they may ask right now is the
     * controller's call, so the answer can explain why not.
     */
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
            'models' => ['required', 'array', 'min:1'],
            'models.*' => ['integer', Rule::in(app(CalcoAccess::class)->requestableModels($this->user())->modelKeys())],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'city' => ['required', 'string', 'max:120'],
            'province' => ['required', 'string', Rule::in(array_keys(config('biz.geo.states')))],
            'placements' => ['required', 'array', 'min:1'],
            'placements.*' => [Rule::enum(CalcoPlacement::class)],
            'print_shop' => ['nullable', 'string', 'max:160'],
            'reason' => ['required', 'string', 'min:20', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'models.required' => 'Elegí al menos un modelo de calco.',
            'models.*.in' => 'Uno de los modelos elegidos no está disponible.',
            'quantity.required' => 'Contanos cuántas calcos pensás imprimir, aunque sea aproximado.',
            'quantity.min' => 'La cantidad tiene que ser al menos 1.',
            'quantity.max' => 'Para más de 10.000 calcos escribinos directamente.',
            'city.required' => 'Contanos tu localidad.',
            'province.required' => 'Elegí tu provincia.',
            'province.in' => 'Elegí una provincia de la lista.',
            'placements.required' => 'Elegí al menos un lugar donde vas a pegarlas.',
            'reason.required' => 'Contanos por qué querés sumarte.',
            'reason.min' => 'Contanos un poco más (al menos 20 caracteres).',
        ];
    }

    /**
     * @return array{quantity: int, city: string, province: string, placements: array<int, string>, print_shop: ?string, reason: string}
     */
    public function details(): array
    {
        return [
            'quantity' => (int) $this->validated('quantity'),
            'city' => trim($this->validated('city')),
            'province' => $this->validated('province'),
            'placements' => array_values(array_unique($this->validated('placements'))),
            'print_shop' => filled($this->validated('print_shop')) ? trim($this->validated('print_shop')) : null,
            'reason' => trim($this->validated('reason')),
        ];
    }

    /**
     * @return array<int, int>
     */
    public function modelIds(): array
    {
        return array_values(array_unique(array_map('intval', $this->validated('models'))));
    }
}
