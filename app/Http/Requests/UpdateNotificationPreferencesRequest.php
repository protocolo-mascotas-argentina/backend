<?php

namespace App\Http\Requests;

use App\Enums\NotificationType;
use App\Services\Push\PushGate;
use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'types' => ['nullable', 'array'],
            'types.*' => ['array'],
            'types.*.enabled' => ['nullable', 'boolean'],
            'types.*.muted' => ['nullable', 'boolean'],
            'types.*.push' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'types.array' => 'La configuración de avisos no es válida.',
        ];
    }

    /**
     * Normalised choices, one entry per type the panel showed. Anything the form
     * did not submit counts as unchecked, which is how a checkbox opt-out reads.
     * Staff-only types the user never saw are left out so their defaults hold.
     * The push switch is only read when the panel offered it; otherwise the
     * stored choice stays.
     *
     * @return array<string, array{enabled: bool, muted: bool, push?: bool}>
     */
    public function choices(): array
    {
        $submitted = $this->validated('types') ?? [];
        $pushOffered = app(PushGate::class)->isAvailableFor($this->user());

        $choices = [];

        foreach (NotificationType::cases() as $type) {
            $permission = $type->staffPermission();

            if ($permission !== null && ! $this->user()->can($permission)) {
                continue;
            }

            $entry = $submitted[$type->value] ?? [];

            $choices[$type->value] = [
                'enabled' => (bool) filter_var($entry['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'muted' => (bool) filter_var($entry['muted'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];

            if ($pushOffered && ! $type->isGeneral()) {
                $choices[$type->value]['push'] = (bool) filter_var($entry['push'] ?? false, FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $choices;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'types' => 'avisos',
        ];
    }
}
