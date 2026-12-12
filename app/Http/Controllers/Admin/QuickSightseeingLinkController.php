<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ReverseGeoCodeCoordinates;
use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\QuickSightseeing;
use App\Utils\Enums\Species;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuickSightseeingLinkController extends Controller
{
    public function __construct(
        private ReverseGeoCodeCoordinates $reverseGeoCode
    ) {}

    /**
     * Show form to link a quick sighting to a lost pet
     */
    public function create(FormSubmission $formSubmission)
    {
        $this->authorize('manage posts');

        // Ensure it's a quick sighting
        if ($formSubmission->type !== 'QS') {
            abort(404);
        }

        $payload = $formSubmission->getPayload();
        $quickSightseeing = $formSubmission->quickSightseeing;

        return view('admin.quick-sightings.link', [
            'formSubmission' => $formSubmission,
            'payload' => $payload,
            'quickSightseeing' => $quickSightseeing,
            'summary' => $this->summary($payload),
        ]);
    }

    /**
     * The sighting facts the operator compares against the lost post, already
     * formatted so the view stays free of PHP.
     *
     * @param  array<string, mixed>  $payload
     * @return array{species: string, gender: string, seenAt: ?string, description: string}
     */
    private function summary(array $payload): array
    {
        return [
            'species' => match ($payload['pet_species'] ?? null) {
                'DOG' => '🐕 Perro',
                'CAT' => '🐈 Gato',
                default => 'No especificado',
            },
            'gender' => match ($payload['pet_gender'] ?? null) {
                'M' => '♂️ Macho',
                'F' => '♀️ Hembra',
                default => '⚪ Indeterminado',
            },
            'seenAt' => isset($payload['seen_at'])
                ? Carbon::parse($payload['seen_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i')
                : null,
            'description' => $payload['description'] ?? 'Sin descripción',
        ];
    }

    /**
     * Link a quick sighting to a lost pet
     */
    public function store(Request $request, FormSubmission $formSubmission)
    {
        $this->authorize('manage posts');

        // Ensure it's a quick sighting
        if ($formSubmission->type !== 'QS') {
            abort(404);
        }

        $validated = $request->validate([
            'pet_id' => ['required', 'exists:pets,id'],
        ]);

        // Find the active lost pet by pet ID (petable_id)
        $lostPet = LostPet::where('petable_id', $validated['pet_id'])
            ->where('petable_type', Pet::class)
            ->first();

        if (! $lostPet) {
            throw ValidationException::withMessages([
                'pet_id' => 'No se encontró una mascota perdida activa con este Pet ID.',
            ]);
        }

        $payload = $formSubmission->getPayload();

        // Validate species match
        $qsSpecies = $payload['pet_species'] ?? null;
        if ($qsSpecies) {
            // Convert enum name to value for comparison (DOG -> D, CAT -> C)
            $qsSpeciesValue = match (strtoupper($qsSpecies)) {
                'DOG' => 'D',
                'CAT' => 'C',
                default => $qsSpecies, // Already in value format
            };

            if ($lostPet->species !== $qsSpeciesValue) {
                throw ValidationException::withMessages([
                    'pet_id' => 'La especie del avistamiento rápido ('.$this->getSpeciesName($qsSpecies).') no coincide con la especie de la mascota perdida ('.$this->getSpeciesName($lostPet->species).').',
                ]);
            }
        }

        // Validate gender match (allow if quick sighting gender is undetermined)
        $qsGender = $payload['pet_gender'] ?? null;
        if ($qsGender && $qsGender !== 'U' && $lostPet->gender !== $qsGender) {
            throw ValidationException::withMessages([
                'pet_id' => 'El sexo del avistamiento rápido ('.$this->getGenderName($qsGender).') no coincide con el sexo de la mascota perdida ('.$this->getGenderName($lostPet->gender).').',
            ]);
        }

        DB::transaction(function () use ($formSubmission, $lostPet, $payload) {
            // Create or update QuickSightseeing record
            $quickSightseeing = $formSubmission->quickSightseeing;

            if (! $quickSightseeing) {
                // Attempt reverse geocoding if we have GPS but no manual location
                $manualLocation = $payload['manual_location'] ?? null;

                if (! $manualLocation && isset($payload['gps_latitude'], $payload['gps_longitude'])) {
                    try {
                        $geocodedAddress = $this->reverseGeoCode->execute(
                            (float) $payload['gps_latitude'],
                            (float) $payload['gps_longitude']
                        );

                        if ($geocodedAddress && isset($geocodedAddress['formatted_address'])) {
                            $manualLocation = $geocodedAddress['formatted_address'];
                        }
                    } catch (\Exception $e) {
                        logger()->warning("Failed to reverse geocode coordinates: {$e->getMessage()}");
                    }
                }

                $quickSightseeing = QuickSightseeing::create([
                    'seen_at' => isset($payload['seen_at']) ? Carbon::parse($payload['seen_at']) : now(),
                    'description' => $payload['description'] ?? '',
                    'gps_latitude' => $payload['gps_latitude'] ?? null,
                    'gps_longitude' => $payload['gps_longitude'] ?? null,
                    'gps_accuracy' => $payload['gps_accuracy'] ?? null,
                    'manual_location' => $manualLocation,
                    'species' => $payload['pet_species'] ?? 'DOG',
                    'gender' => $payload['pet_gender'] ?? 'U',
                    'form_submission_id' => $formSubmission->id,
                    'user_id' => $formSubmission->user_id,
                ]);
            }

            // Link to lost pet
            $quickSightseeing->linked_post_id = $lostPet->id;
            $quickSightseeing->linked_post_type = LostPet::class;
            $quickSightseeing->linked_at = now();
            $quickSightseeing->linked_by = auth()->id();
            $quickSightseeing->save();
        });

        activity()
            ->causedBy(auth()->user())
            ->performedOn($formSubmission)
            ->withProperties([
                'lost_pet_id' => $lostPet->id,
                'lost_pet_token' => $lostPet->token,
            ])
            ->log("vinculó avistamiento rápido {$formSubmission->event_id} con mascota perdida #{$lostPet->id}");

        return redirect()->route('admin.quick-sightings.show', $formSubmission)
            ->with('status', 'Avistamiento rápido vinculado exitosamente.');
    }

    /**
     * Unlink a quick sighting from a lost pet
     */
    public function destroy(FormSubmission $formSubmission)
    {
        $this->authorize('manage posts');

        // Ensure it's a quick sighting
        if ($formSubmission->type !== 'QS') {
            abort(404);
        }

        $quickSightseeing = $formSubmission->quickSightseeing;

        if (! $quickSightseeing || ! $quickSightseeing->isLinked()) {
            return redirect()->route('admin.quick-sightings.show', $formSubmission)
                ->with('error', 'Este avistamiento rápido no está vinculado.');
        }

        $linkedPostId = $quickSightseeing->linked_post_id;
        $linkedPostType = $quickSightseeing->linked_post_type;

        $quickSightseeing->linked_post_id = null;
        $quickSightseeing->linked_post_type = null;
        $quickSightseeing->linked_at = null;
        $quickSightseeing->linked_by = null;
        $quickSightseeing->save();

        activity()
            ->causedBy(auth()->user())
            ->performedOn($formSubmission)
            ->withProperties([
                'unlinked_post_id' => $linkedPostId,
                'unlinked_post_type' => $linkedPostType,
            ])
            ->log("desvinculó avistamiento rápido {$formSubmission->event_id}");

        return redirect()->route('admin.quick-sightings.show', $formSubmission)
            ->with('status', 'Avistamiento rápido desvinculado exitosamente.');
    }

    /**
     * Get human-readable species name
     */
    private function getSpeciesName(string $species): string
    {
        return match ($species) {
            'DOG', Species::DOG->value => 'Perro',
            'CAT', Species::CAT->value => 'Gato',
            default => $species,
        };
    }

    /**
     * Get human-readable gender name
     */
    private function getGenderName(string $gender): string
    {
        return match ($gender) {
            'M' => 'Macho',
            'F' => 'Hembra',
            'U' => 'Indeterminado',
            default => $gender,
        };
    }
}
