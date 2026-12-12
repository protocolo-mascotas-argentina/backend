<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PetFeatureStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePetFeatureSettingsRequest;
use App\Models\Pet;
use App\Models\PetFeature;
use App\Settings\PetFeatureSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The switch and the limits of señas particulares, with a glance at coverage.
 */
class PetFeatureSettingsController extends Controller
{
    public function index(PetFeatureSettings $settings): View
    {
        $this->authorize('system');

        $byStatus = PetFeature::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.pet-features.settings', [
            'settings' => $settings,
            'stats' => [
                'extracted' => Pet::query()->whereNotNull('features_extracted_at')->count(),
                'withFeatures' => PetFeature::query()->searchable()->distinct()->count('pet_id'),
                'suggested' => (int) ($byStatus[PetFeatureStatus::Suggested->value] ?? 0),
                'confirmed' => (int) ($byStatus[PetFeatureStatus::Confirmed->value] ?? 0),
                'rejected' => (int) ($byStatus[PetFeatureStatus::Rejected->value] ?? 0),
            ],
        ]);
    }

    public function update(UpdatePetFeatureSettingsRequest $request, PetFeatureSettings $settings): RedirectResponse
    {
        $previous = $settings->toArray();

        $settings->enabled = $request->boolean('enabled');
        $settings->minConfidence = (int) $request->validated('min_confidence');
        $settings->maxFeatures = (int) $request->validated('max_features');
        $settings->maxPhotos = (int) $request->validated('max_photos');
        $settings->candidateCap = (int) $request->validated('candidate_cap');
        $settings->save();

        activity()
            ->causedBy($request->user())
            ->withProperties(['from' => $previous, 'to' => $settings->toArray()])
            ->log('Ajustó las señas particulares');

        return redirect()
            ->route('admin.pet-features.settings')
            ->with('success', 'Ajustes de señas particulares guardados.');
    }
}
