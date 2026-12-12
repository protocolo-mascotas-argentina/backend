<?php

namespace App\Http\Requests\Admin;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Takes the pet's public MMN reference, the number moderators see everywhere,
 * and resolves the case post behind it.
 */
class TriggerPhotoSimilarityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage posts') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pet' => 'required|string|max:30',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pet.required' => 'Indicá el número de mascota (MMN).',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && $this->targetPost() === null) {
                    $validator->errors()->add('pet', 'No existe una publicación para la mascota '.$this->input('pet').'.');
                }
            },
        ];
    }

    public function targetPost(): LostPet|FoundPet|SeenPet|null
    {
        $petId = Pet::parseReference((string) $this->input('pet'));

        return $petId === null ? null : Pet::query()->find($petId)?->getCasePost();
    }
}
