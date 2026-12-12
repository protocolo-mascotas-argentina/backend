<?php

namespace App\Http\Requests\Admin;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class PhotoSimilarityIndexRequest extends FormRequest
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
            'min' => 'nullable|integer|between:0,100',
            'kind' => 'nullable|in:all,found,seen',
            'sort' => 'nullable|in:score,recent',
            'pet' => 'nullable|string|max:30',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'min.between' => 'La similitud mínima va de 0 a 100.',
            'kind.in' => 'El tipo de publicación no es válido.',
            'sort.in' => 'El orden no es válido.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && filled($this->input('pet')) && $this->filteredPost() === null) {
                    $validator->errors()->add('pet', 'No existe una publicación para la mascota '.$this->input('pet').'.');
                }
            },
        ];
    }

    /**
     * @return array{min: int, kind: string, sort: string, pet: string, post: LostPet|FoundPet|SeenPet|null}
     */
    public function filters(): array
    {
        return [
            'min' => (int) $this->validated('min', 0),
            'kind' => (string) $this->validated('kind', 'all'),
            'sort' => (string) $this->validated('sort', 'score'),
            'pet' => trim((string) $this->validated('pet', '')),
            'post' => $this->filteredPost(),
        ];
    }

    /**
     * The case post behind the MMN reference typed in the filter, if any.
     */
    private function filteredPost(): LostPet|FoundPet|SeenPet|null
    {
        $petId = Pet::parseReference((string) $this->input('pet'));

        return $petId === null ? null : Pet::query()->find($petId)?->getCasePost();
    }
}
