<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use App\Models\PetCredential;
use App\Services\Credential\CredentialIssuer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Editing an issued IDM.
 *
 * Photos, stories and notes are the family's to change whenever they like.
 * Anything that identifies the animal is what the document actually certifies,
 * so changing it issues a new version and leaves the replaced one on record.
 */
class CredentialReissueController extends Controller
{
    /**
     * Fields the family may change on their own without a new version.
     *
     * @var array<int, string>
     */
    private const FREE_FIELDS = [
        'story',
        'description',
        'health_notes',
        'personality_notes',
        'additional_notes',
        'background_id',
        'sterilized_at',
        'sterilized_by',
        'health_book_number',
        'rabies_vaccinated_at',
    ];

    /**
     * Descriptors that live on the animal and legitimately change over its
     * life. A new version for a pet putting on two kilos would be absurd.
     *
     * @var array<int, string>
     */
    private const FREE_PET_FIELDS = [
        'weight_kg',
        'height_cm',
        'tail_notes',
        'description',
    ];

    public function edit(string $petCredential, Request $request): View
    {
        $credential = $this->authorized($petCredential, $request);

        return view('pets.credential.edit', [
            'credential' => $credential,
            'pet' => $credential->petable,
            'identityFields' => CredentialIssuer::IDENTITY_FIELDS,
        ]);
    }

    public function update(
        string $petCredential,
        Request $request,
        CredentialIssuer $issuer,
    ): RedirectResponse {
        $credential = $this->authorized($petCredential, $request);

        $validated = $request->validate([
            'story' => 'nullable|string',
            'description' => 'nullable|string',
            'health_notes' => 'nullable|string',
            'personality_notes' => 'nullable|string',
            'additional_notes' => 'nullable|string',
            'background_id' => 'nullable|integer|exists:backgrounds,id',
            'sterilized_at' => 'nullable|date|before_or_equal:today',
            'sterilized_by' => 'nullable|string|max:191',
            'health_book_number' => 'nullable|string|max:191',
            'rabies_vaccinated_at' => 'nullable|date|before_or_equal:today',
            'pet_weight_kg' => 'nullable|numeric|min:0.1|max:200',
            'pet_height_cm' => 'nullable|integer|min:5|max:200',
            'pet_tail_notes' => 'nullable|string|max:255',
            'pet_remarks' => 'nullable|string',
            'tattoo_code' => 'nullable|string|max:191',
            'pet_name' => 'nullable|string|min:3',
            'gender' => 'nullable|in:F,M',
            'microchip_id' => 'nullable|string|max:191',
            'microchip_provider' => 'nullable|string|max:191',
            'microchip_registered_at' => 'nullable|date',
        ]);

        $credential->update(array_intersect_key($validated, array_flip(self::FREE_FIELDS)));

        $this->updatePetDescriptors($credential, $validated);

        $identityChanges = $this->identityChanges($credential, $validated);

        if ($identityChanges === []) {
            return back()->with('success', 'Guardamos los cambios en la ficha.');
        }

        $issuer->reissue(
            credential: $credential,
            changes: $identityChanges,
            actor: $request->user(),
        );

        return back()->with('success', 'Corregimos los datos y emitimos una nueva versión del IDM.');
    }

    /**
     * Only fields that really differ produce a new version.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function identityChanges(PetCredential $credential, array $validated): array
    {
        $candidates = array_intersect_key($validated, array_flip(CredentialIssuer::IDENTITY_FIELDS));

        $changes = [];

        foreach ($candidates as $field => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            if ((string) $credential->getAttribute($field) === (string) $value) {
                continue;
            }

            $changes[$field] = $value;
        }

        return $changes;
    }

    private function authorized(string $token, Request $request): PetCredential
    {
        $credential = PetCredential::query()->where('token', $token)->firstOrFail();

        abort_unless(
            $credential->isOwnedBy($request->user()) || $request->user()?->can('manage posts'),
            403
        );

        return $credential;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function updatePetDescriptors(PetCredential $credential, array $validated): void
    {
        $pet = $credential->petable;

        if (! $pet instanceof Pet) {
            return;
        }

        $values = array_filter([
            'weight_kg' => $validated['pet_weight_kg'] ?? null,
            'height_cm' => $validated['pet_height_cm'] ?? null,
            'tail_notes' => $validated['pet_tail_notes'] ?? null,
            'description' => $validated['pet_remarks'] ?? null,
        ], fn ($value): bool => $value !== null && $value !== '');

        if ($values !== []) {
            $pet->forceFill(array_intersect_key($values, array_flip(self::FREE_PET_FIELDS)))->save();
        }
    }
}
