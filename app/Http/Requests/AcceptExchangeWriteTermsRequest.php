<?php

namespace App\Http\Requests;

use App\Models\ExchangePartner;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The developer of a platform granted cases:write accepting what publishing
 * found cases on Misión Mascota commits them to.
 */
class AcceptExchangeWriteTermsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $partner = $this->route('exchangePartner');

        return $partner instanceof ExchangePartner && $partner->user()->is($this->user());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'write_terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'write_terms.accepted' => 'Para publicar casos tenés que aceptar las condiciones de publicación.',
        ];
    }
}
