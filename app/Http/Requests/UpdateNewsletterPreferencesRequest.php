<?php

namespace App\Http\Requests;

use App\Enums\NewsletterAudience;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateNewsletterPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'audiences' => ['nullable', 'array'],
            'audiences.*' => ['string', Rule::enum(NewsletterAudience::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'audiences.array' => 'La selección de boletines no es válida.',
            'audiences.*.enum' => 'Elegiste un boletín que no existe.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'audiences' => 'boletines',
        ];
    }

    /**
     * Audiences the user ticked, de-duplicated. Authorisation of each audience
     * (role gating, group mapping) happens in the service.
     *
     * @return array<int, string>
     */
    public function chosenAudiences(): array
    {
        return array_values(array_unique($this->validated('audiences') ?? []));
    }
}
