<?php

namespace App\Http\Requests\Admin;

use App\Models\FormSubmission;
use App\Models\Pet;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Species;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared by the pet and the submission entry points: the record being fixed is
 * whichever of `{pet}` or `{formSubmission}` the route bound.
 */
class ChangeSpeciesRequest extends FormRequest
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
            'species' => [
                'required',
                Rule::in(array_map(fn (Species $species): string => $species->value, Species::concrete())),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === $this->currentSpecies()?->value) {
                        $fail('La especie nueva debe ser distinta a la actual.');
                    }
                },
            ],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'species.required' => 'Elegí la especie correcta.',
            'species.in' => 'La especie debe ser perro o gato.',
            'reason.required' => 'Explicá el motivo de la corrección.',
            'reason.max' => 'El motivo no puede superar los 1000 caracteres.',
        ];
    }

    public function species(): Species
    {
        return Species::from((string) $this->validated('species'));
    }

    private function currentSpecies(): ?Species
    {
        $pet = $this->route('pet');

        if ($pet instanceof Pet) {
            return Species::tryFrom((string) $pet->species);
        }

        $submission = $this->route('formSubmission');

        if (! $submission instanceof FormSubmission) {
            return null;
        }

        $submissionPet = $submission->casePet();

        if ($submissionPet !== null) {
            return Species::tryFrom((string) $submissionPet->species);
        }

        return FormType::tryFrom((string) $submission->type)?->species();
    }
}
