<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Pairs dropped into a list, either pasted as references or sent by an
 * "Agregar a lista" button from a pair's own page.
 */
class StoreReviewListEntriesRequest extends FormRequest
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
            'review_list' => ['required', 'string', 'max:26'],
            'pairs' => ['required_without:pair', 'nullable', 'string', 'max:5000'],
            'pair' => ['required_without:pairs', 'nullable', 'string', 'max:20'],
            'note' => ['nullable', 'string', 'max:1000'],
            'title' => [Rule::requiredIf(fn (): bool => $this->input('review_list') === 'nueva'), 'nullable', 'string', 'max:160'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'review_list.required' => 'Elegí una lista o creá una nueva.',
            'pairs.required_without' => 'Pegá al menos una referencia.',
            'title.required' => 'Poné un título para la lista nueva.',
        ];
    }

    public function pairsInput(): string
    {
        return $this->filled('pair') ? $this->string('pair')->toString() : $this->string('pairs')->toString();
    }
}
