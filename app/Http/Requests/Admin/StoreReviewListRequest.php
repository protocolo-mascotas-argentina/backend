<?php

namespace App\Http\Requests\Admin;

use App\Models\Pet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreReviewListRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:160'],
            'focus_pet' => ['nullable', 'string', 'max:20', function (string $attribute, mixed $value, \Closure $fail): void {
                $id = Pet::parseReference((string) $value);

                if ($id === null || ! Pet::query()->whereKey($id)->exists()) {
                    $fail('No encontramos esa mascota. Usá una referencia como MMN 123.');
                }
            }],
            'public_note' => ['nullable', 'string', 'max:2000'],
            'internal_note' => ['nullable', 'string', 'max:2000'],
            'expiry_days' => ['nullable', 'integer', 'min:1', 'max:'.(int) config('biz.review_lists.max_expiry_days', 30)],
            'pairs' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Poné un título que identifique la lista.',
            'expiry_days.max' => 'Una lista puede durar como mucho :max días.',
        ];
    }

    /**
     * @return array{title: string, public_note: ?string, internal_note: ?string, focus_pet_id: ?int, expiry_days: ?int}
     */
    public function listAttributes(): array
    {
        return [
            'title' => $this->string('title')->toString(),
            'public_note' => $this->input('public_note'),
            'internal_note' => $this->input('internal_note'),
            'focus_pet_id' => $this->filled('focus_pet') ? Pet::parseReference($this->string('focus_pet')->toString()) : null,
            'expiry_days' => $this->filled('expiry_days') ? $this->integer('expiry_days') : null,
        ];
    }
}
