<?php

namespace App\Http\Requests;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\ReunitedPet;
use App\Services\Reunions\ReunionWall;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Hide a card from the reunions wall, or bring it back. Only the owners of the
 * posts behind the card, or the system team, may do it.
 */
class ReunionVisibilityRequest extends FormRequest
{
    private ReunitedPet|LostPet|FoundPet|null $subject = null;

    public function authorize(ReunionWall $wall): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        return $user->can('system')
            || in_array($user->id, $wall->ownerIds($this->subject()), true);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'hidden' => 'required|boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hidden.required' => 'Indicá si querés ocultar o mostrar el reencuentro.',
            'hidden.boolean' => 'Indicá si querés ocultar o mostrar el reencuentro.',
        ];
    }

    public function subject(): ReunitedPet|LostPet|FoundPet
    {
        return $this->subject ??= app(ReunionWall::class)->resolve(
            (string) $this->route('type'),
            (int) $this->route('id'),
        );
    }
}
