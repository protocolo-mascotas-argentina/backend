<?php

namespace App\Http\Requests\QuickSearch;

use App\Enums\PetPostKind;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A 👍 / 👎 on one result of a search.
 */
class RateQuickSearchResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('rate', $this->route('quickSearch')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(PetPostKind::class)],
            'post_id' => ['required', 'integer', 'min:1'],
            'useful' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kind.required' => 'Falta el tipo de publicación.',
            'post_id.required' => 'Falta la publicación.',
            'useful.required' => 'Indicá si te sirvió.',
        ];
    }

    public function resultKey(): string
    {
        return $this->validated('kind').':'.(int) $this->validated('post_id');
    }
}
