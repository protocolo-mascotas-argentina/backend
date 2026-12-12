<?php

namespace App\Http\Requests\Admin;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Names one post of the list, whose family the list is sent or linked to.
 */
class ReviewListRecipientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage lists') === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'side' => ['required', 'in:lost,found,seen'],
            'post_id' => ['required', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'side.required' => 'Falta indicar a qué publicación enviar la lista.',
            'post_id.required' => 'Falta indicar a qué publicación enviar la lista.',
        ];
    }

    public function targetPost(): LostPet|FoundPet|SeenPet
    {
        $class = match ($this->string('side')->toString()) {
            'lost' => LostPet::class,
            'found' => FoundPet::class,
            default => SeenPet::class,
        };

        return $class::query()->findOrFail($this->integer('post_id'));
    }
}
