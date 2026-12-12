<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateReviewListRequest extends FormRequest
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
            'public_note' => ['nullable', 'string', 'max:2000'],
            'internal_note' => ['nullable', 'string', 'max:2000'],
            'expires_on' => ['required', 'date', 'after:today', 'before_or_equal:'.now()->addDays((int) config('biz.review_lists.max_expiry_days', 30))->toDateString()],
            'guest_view_enabled' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Poné un título que identifique la lista.',
            'expires_on.after' => 'El vencimiento tiene que ser una fecha futura.',
            'expires_on.before_or_equal' => 'Una lista no puede vencer más allá del :date.',
        ];
    }
}
