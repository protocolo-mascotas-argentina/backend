<?php

namespace App\Http\Requests;

use App\Enums\PetPostAbility;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateExchangeConsentRequest extends FormRequest
{
    /**
     * The owner decides for their own post; staff who moderate posts can act on
     * an owner's request. Imported posts are never shared, so there is nothing
     * to decide.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $post = $this->casePost();

        if (is_null($user) || is_null($post) || ! $post->canBeSharedWithPartners()) {
            return false;
        }

        return $user->can(PetPostAbility::Own, $post)
            || $user->can('manage posts')
            || $user->can('system');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'shared' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'shared.required' => 'Indicá si querés compartir el caso con otras plataformas.',
            'shared.boolean' => 'Indicá si querés compartir el caso con otras plataformas.',
        ];
    }

    /**
     * The post behind the route's pet, whatever its kind.
     */
    public function casePost(): LostPet|FoundPet|SeenPet|null
    {
        $pet = $this->route('pet');

        return $pet instanceof Pet ? $pet->getCasePost() : null;
    }
}
