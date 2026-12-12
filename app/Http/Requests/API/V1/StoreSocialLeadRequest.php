<?php

namespace App\Http\Requests\API\V1;

use App\Enums\SocialLeadCertainty;
use App\Models\Pet;
use App\Models\PhotoLookup;
use App\Models\QuickSearch;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * "Vale la pena revisar" from the browser extension: the social post the
 * person was looking at, the case (MMN) it may be about, how sure they are,
 * and the searches that showed them that case.
 */
class StoreSocialLeadRequest extends FormRequest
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
            'reference' => ['required', 'string', 'max:20'],
            'url' => ['required', 'string', 'max:1024', 'url:http,https'],
            'certainty' => ['required', Rule::enum(SocialLeadCertainty::class)],
            'quick_search_id' => ['nullable', 'integer', 'required_without:photo_lookup_id'],
            'photo_lookup_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reference.required' => 'Falta la publicación de Misión Mascota.',
            'url.required' => 'Falta el enlace de la publicación en redes.',
            'url.url' => 'El enlace de la publicación no es válido.',
            'certainty.required' => 'Contanos qué tan parecida te parece.',
            'quick_search_id.required_without' => 'Falta la búsqueda en la que apareció.',
        ];
    }

    public function pet(): ?Pet
    {
        $id = Pet::parseReference($this->validated('reference'));

        return $id === null ? null : Pet::query()->find($id);
    }

    public function certainty(): SocialLeadCertainty
    {
        return SocialLeadCertainty::from($this->validated('certainty'));
    }

    public function quickSearch(): ?QuickSearch
    {
        $id = $this->validated('quick_search_id');

        return $id === null ? null : QuickSearch::query()->find($id);
    }

    public function photoLookup(): ?PhotoLookup
    {
        $id = $this->validated('photo_lookup_id');

        return $id === null ? null : PhotoLookup::query()->find($id);
    }
}
