<?php

namespace App\Http\Requests;

use App\Enums\PetPostAbility;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Utils\Enums\PostStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSearchWalksOptinRequest extends FormRequest
{
    /**
     * Only an active lost or found post walks: a sighting has no pet to look
     * for, and a closed case has nothing left to search. The owner decides;
     * staff who moderate posts can act on an owner's request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $post = $this->casePost();

        if (is_null($user) || is_null($post) || $post->status !== PostStatus::ACTIVE->value) {
            return false;
        }

        return $user->can(PetPostAbility::Manage, $post)
            || $user->can('manage posts')
            || $user->can('system');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'opted_in' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'opted_in.required' => 'Indicá si querés sumarte a las caminatas solidarias.',
            'opted_in.boolean' => 'Indicá si querés sumarte a las caminatas solidarias.',
        ];
    }

    /**
     * The lost or found post behind the route's pet.
     */
    public function casePost(): LostPet|FoundPet|null
    {
        $pet = $this->route('pet');

        return $pet instanceof Pet ? ($pet->lostPet ?? $pet->foundPet) : null;
    }
}
