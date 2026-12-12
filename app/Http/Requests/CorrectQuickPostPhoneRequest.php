<?php

namespace App\Http\Requests;

use App\Enums\PetPostAbility;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Rules\ArgentinePhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CorrectQuickPostPhoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $submission = $this->submission();

        if ($user === null || ! $submission->isQuickPost()) {
            return false;
        }

        $post = $submission->reportable;

        if ($post instanceof LostPet || $post instanceof FoundPet) {
            return $user->can(PetPostAbility::Manage, $post);
        }

        return $submission->user()->is($user);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'contact_phone' => ['required', 'string', 'max:32', new ArgentinePhoneNumber],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contact_phone.required' => 'Escribí el teléfono correcto.',
        ];
    }

    public function submission(): FormSubmission
    {
        return FormSubmission::query()->where('event_id', (string) $this->route('token'))->firstOrFail();
    }

    public function phone(): string
    {
        return trim((string) $this->validated('contact_phone'));
    }
}
