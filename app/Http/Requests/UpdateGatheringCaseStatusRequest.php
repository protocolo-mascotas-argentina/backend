<?php

namespace App\Http\Requests;

use App\Services\Gatherings\GatheringCaseAssignments;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGatheringCaseStatusRequest extends FormRequest
{
    /**
     * The gathering's admins or the family running the lost or found post.
     */
    public function authorize(GatheringCaseAssignments $assignments): bool
    {
        $post = $this->route('lostPet') ?? $this->route('foundPet');

        return $this->user() !== null
            && $post !== null
            && $assignments->canManage($this->user(), $this->route('gathering'), $post);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(GatheringCaseAssignments::STATUSES)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Elegí un estado para el caso.',
            'status.in' => 'El estado elegido no es válido.',
            'notes.max' => 'Las notas no pueden superar los 1000 caracteres.',
        ];
    }
}
