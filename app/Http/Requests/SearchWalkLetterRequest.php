<?php

namespace App\Http\Requests;

use App\Enums\PetPostAbility;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Utils\Enums\PostStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SearchWalkLetterRequest extends FormRequest
{
    /**
     * Whoever invites the barrio to walk must be walking too: only an active
     * lost or found post already counted in for the caminatas prints the
     * letter. The owner prints it; staff who moderate posts can on request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $post = $this->casePost();

        if (is_null($user) || is_null($post) || $post->status !== PostStatus::ACTIVE->value || ! $post->wantsSearchWalks()) {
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
            'zona' => ['nullable', 'string', 'max:60'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'zona.string' => 'Escribí el barrio o la localidad.',
            'zona.max' => 'El barrio o la localidad no puede tener más de 60 caracteres.',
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
