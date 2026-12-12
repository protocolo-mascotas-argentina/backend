<?php

namespace App\Http\Requests;

use App\Enums\UserIdentity;
use App\Enums\UserIntent;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserIntakeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'intents' => ['required', 'array', 'min:1'],
            'intents.*' => ['string', 'distinct', Rule::enum(UserIntent::class)],
            'intent_other' => ['nullable', 'string', 'max:200', Rule::requiredIf(fn (): bool => in_array(UserIntent::Other->value, (array) $this->input('intents'), true))],
            'identity' => ['required', Rule::enum(UserIdentity::class)],
            'identity_other' => ['nullable', 'string', 'max:200', Rule::requiredIf(fn (): bool => $this->input('identity') === UserIdentity::Other->value)],
            'business_name' => ['nullable', 'string', 'max:150'],
            'business_locality' => ['nullable', 'string', 'max:150'],
            'business_contact' => ['nullable', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'intents.required' => 'Elegí al menos un motivo.',
            'intents.*.enum' => 'Elegí motivos de la lista.',
            'intent_other.required' => 'Contanos cuál es el otro motivo.',
            'identity.required' => 'Contanos quién sos.',
            'identity.enum' => 'Elegí una opción de la lista.',
            'identity_other.required' => 'Contanos quién sos.',
        ];
    }

    /**
     * The answer as stored: free text only when its option is picked and the
     * business fields only for business identities.
     *
     * @return array{intents: list<string>, intent_other: ?string, identity: string, identity_other: ?string, business_name: ?string, business_locality: ?string, business_contact: ?string}
     */
    public function intake(): array
    {
        $intents = array_values(array_unique($this->validated('intents')));
        $identity = UserIdentity::from($this->validated('identity'));
        $isBusiness = $identity->isBusiness();

        return [
            'intents' => $intents,
            'intent_other' => in_array(UserIntent::Other->value, $intents, true) ? $this->validated('intent_other') : null,
            'identity' => $identity->value,
            'identity_other' => $identity === UserIdentity::Other ? $this->validated('identity_other') : null,
            'business_name' => $isBusiness ? $this->validated('business_name') : null,
            'business_locality' => $isBusiness ? $this->validated('business_locality') : null,
            'business_contact' => $isBusiness ? $this->validated('business_contact') : null,
        ];
    }
}
