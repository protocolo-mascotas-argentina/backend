<?php

namespace App\Http\Requests;

use App\Enums\PetPostAbility;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateInstagramConsentRequest extends FormRequest
{
    /**
     * The holder decides for their own post; staff who moderate posts can act
     * on a family's request. Imported posts never go out, so there is nothing
     * to decide.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $post = $this->casePost();

        if (is_null($user) || is_null($post) || ! $post->canBeOnInstagram()) {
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
            'allowed' => ['required', 'boolean'],
            'mention' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'allowed.required' => 'Indicá si podemos publicar el caso en nuestro Instagram.',
            'allowed.boolean' => 'Indicá si podemos publicar el caso en nuestro Instagram.',
            'mention.boolean' => 'Indicá si podemos mencionar tu cuenta de Instagram.',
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
