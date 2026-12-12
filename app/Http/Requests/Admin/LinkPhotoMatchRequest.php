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
 * A moderator turning a full photo search hit into an engine record: a lost
 * post and a found post (comparison) or a seen post (sighting).
 */
class LinkPhotoMatchRequest extends FormRequest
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
            'seed' => 'required|integer',
            'match' => 'required|integer|different:seed',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'seed.required' => 'Falta la mascota buscada.',
            'match.required' => 'Falta la mascota encontrada.',
            'match.different' => 'No se puede vincular una mascota consigo misma.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->pair() === null) {
                    $validator->errors()->add('match', 'Solo se puede vincular una publicación de perdido con una de encontrado o avistado.');
                }
            },
        ];
    }

    public function seedPost(): LostPet|FoundPet|SeenPet|null
    {
        return Pet::query()->find((int) $this->input('seed'))?->getCasePost();
    }

    /**
     * @return array{0: LostPet, 1: FoundPet|SeenPet}|null
     */
    public function pair(): ?array
    {
        $seed = $this->seedPost();
        $match = Pet::query()->find((int) $this->input('match'))?->getCasePost();

        return match (true) {
            $seed instanceof LostPet && ! $match instanceof LostPet && $match !== null => [$seed, $match],
            $match instanceof LostPet && ! $seed instanceof LostPet && $seed !== null => [$match, $seed],
            default => null,
        };
    }
}
