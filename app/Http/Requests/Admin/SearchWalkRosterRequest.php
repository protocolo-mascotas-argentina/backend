<?php

namespace App\Http\Requests\Admin;

use App\Services\SearchWalks\SearchWalkRoster;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchWalkRosterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage local networks');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in([SearchWalkRoster::STATUS_ALL, ...array_column(PostStatus::cases(), 'value')])],
            'type' => ['nullable', Rule::in([SearchWalkRoster::KIND_LOST, SearchWalkRoster::KIND_FOUND, SearchWalkRoster::KIND_VOLUNTEER])],
            'species' => ['nullable', Rule::in(array_map(fn (Species $species): string => $species->value, Species::concrete()))],
            'zone' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.in' => 'Elegí un estado de la lista.',
            'type.in' => 'Elegí perdido, encontrado o vecino.',
            'species.in' => 'Elegí perro o gato.',
        ];
    }

    /**
     * @return array{status: string, type: ?string, species: ?string}
     */
    public function filters(): array
    {
        return [
            'status' => $this->validated('status') ?? PostStatus::ACTIVE->value,
            'type' => $this->validated('type'),
            'species' => $this->validated('species'),
        ];
    }

    public function zone(): ?string
    {
        return $this->validated('zone');
    }
}
