<?php

namespace App\Http\Requests;

use App\Enums\PetPostAbility;
use App\Models\FoundPet;
use App\Models\Pet;
use App\Utils\Enums\FoundPetCareFlag;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFoundPetCareFlagRequest extends FormRequest
{
    /**
     * The person holding the pet manages their own post; staff who may edit
     * posts manage anyone's.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (is_null($user)) {
            return false;
        }

        $post = $this->foundPet();

        if (is_null($post)) {
            return false;
        }

        return $user->can(PetPostAbility::Manage, $post)
            || $user->can('edit pet')
            || $user->can('system');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'flag' => ['required', 'string', Rule::enum(FoundPetCareFlag::class)],
            'raised' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'flag.required' => 'Indicá qué necesita esta mascota.',
            'raised.required' => 'Indicá si querés activar o desactivar el pedido.',
            'reason.max' => 'El motivo es demasiado largo (máximo 500 caracteres).',
        ];
    }

    public function careFlag(): FoundPetCareFlag
    {
        return FoundPetCareFlag::from($this->string('flag')->toString());
    }

    /**
     * The found pet post behind the route's pet, when there is one.
     */
    public function foundPet(): ?FoundPet
    {
        $pet = $this->route('pet');

        return $pet instanceof Pet ? $pet->foundPet : null;
    }
}
