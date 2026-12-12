<?php

namespace App\Http\Requests;

use App\Enums\PetPostAbility;
use App\Models\LostPet;
use App\Models\Pet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLostPetRewardRequest extends FormRequest
{
    /**
     * The family manages their own offer; staff who moderate posts manage
     * anyone's.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (is_null($user)) {
            return false;
        }

        $post = $this->lostPet();

        if (is_null($post)) {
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
            'offers_reward' => ['required', 'boolean'],
            'reward_amount' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'reward_text' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'offers_reward.required' => 'Indicá si querés ofrecer una recompensa.',
            'reward_amount.integer' => 'El monto tiene que ser un número entero, sin puntos ni signos.',
            'reward_amount.min' => 'El monto tiene que ser mayor a cero.',
            'reward_amount.max' => 'El monto es demasiado alto.',
            'reward_text.max' => 'La nota es demasiado larga (máximo 255 caracteres).',
        ];
    }

    /**
     * The lost pet post behind the route's pet, when there is one.
     */
    public function lostPet(): ?LostPet
    {
        $pet = $this->route('pet');

        return $pet instanceof Pet ? $pet->lostPet : null;
    }
}
