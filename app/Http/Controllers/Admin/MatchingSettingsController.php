<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PetComparison;
use App\Settings\MatchingSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MatchingSettingsController extends Controller
{
    /**
     * Display the matching threshold tuning form.
     */
    public function index(MatchingSettings $settings): View
    {
        $this->authorize('system');

        return view('admin.matching.index', [
            'settings' => $settings,
            'scoreDistribution' => $this->scoreDistribution($settings->comparisonThreshold),
            'matchDistribution' => $this->matchDistribution($settings->matchThreshold),
        ]);
    }

    /**
     * Persist the adjusted thresholds.
     */
    public function update(Request $request, MatchingSettings $settings): RedirectResponse
    {
        $this->authorize('system');

        $validated = $request->validate([
            'comparison_threshold' => 'required|integer|min:0|max:10000',
            'match_threshold' => 'required|integer|min:0|max:100',
            'urgent_sighting_hours' => 'required|integer|min:1|max:720',
            'photo_escalation_score' => 'required|numeric|min:0.5|max:1',
            'sighting_photo_daily_cap' => 'required|integer|min:0|max:5000',
            'comparison_photo_daily_cap' => 'required|integer|min:0|max:5000',
            'rescue_species_score' => 'required|numeric|min:0.5|max:1',
            'rescue_strict_score' => 'required|numeric|min:0.5|max:1',
            'case_review_for_owners' => 'required|boolean',
        ], [], [
            'comparison_threshold' => 'umbral de comparación',
            'match_threshold' => 'umbral de coincidencia',
            'urgent_sighting_hours' => 'horas de urgencia',
            'photo_escalation_score' => 'parecido de fotos',
            'sighting_photo_daily_cap' => 'tope diario de avistajes',
            'comparison_photo_daily_cap' => 'tope diario de comparaciones',
            'rescue_species_score' => 'parecido para segunda mirada de otra especie',
            'rescue_strict_score' => 'parecido para segunda mirada de descartes',
            'case_review_for_owners' => 'repaso para familias',
        ]);

        $previous = $this->snapshot($settings);

        $settings->comparisonThreshold = $validated['comparison_threshold'];
        $settings->matchThreshold = $validated['match_threshold'];
        $settings->urgentSightingHours = (int) $validated['urgent_sighting_hours'];
        $settings->photoEscalationScore = (float) $validated['photo_escalation_score'];
        $settings->sightingPhotoDailyCap = (int) $validated['sighting_photo_daily_cap'];
        $settings->comparisonPhotoDailyCap = (int) $validated['comparison_photo_daily_cap'];
        $settings->rescueSpeciesScore = (float) $validated['rescue_species_score'];
        $settings->rescueStrictScore = (float) $validated['rescue_strict_score'];
        $settings->caseReviewForOwners = (bool) $validated['case_review_for_owners'];
        $settings->save();

        activity()
            ->causedBy(auth()->user())
            ->withProperties([
                'from' => $previous,
                'to' => $this->snapshot($settings),
            ])
            ->log('Ajustó los umbrales de comparación de mascotas');

        return redirect()
            ->route('admin.matching.index')
            ->with('success', 'Umbrales actualizados. Los cambios se aplican a las próximas comparaciones.');
    }

    /**
     * @return array<string, int|float|bool>
     */
    private function snapshot(MatchingSettings $settings): array
    {
        return [
            'comparison_threshold' => $settings->comparisonThreshold,
            'match_threshold' => $settings->matchThreshold,
            'urgent_sighting_hours' => $settings->urgentSightingHours,
            'photo_escalation_score' => $settings->photoEscalationScore,
            'sighting_photo_daily_cap' => $settings->sightingPhotoDailyCap,
            'comparison_photo_daily_cap' => $settings->comparisonPhotoDailyCap,
            'rescue_species_score' => $settings->rescueSpeciesScore,
            'rescue_strict_score' => $settings->rescueStrictScore,
            'case_review_for_owners' => $settings->caseReviewForOwners,
        ];
    }

    /**
     * Count existing comparisons grouped around the creation-gate score, so the
     * admin can see how many records sit just below/above the current threshold
     * before nudging it.
     *
     * @return array{below: int, near_below: int, near_above: int, above: int}
     */
    private function scoreDistribution(int $threshold): array
    {
        $band = 30;

        return [
            'below' => PetComparison::where('score', '<', max(0, $threshold - $band))->count(),
            'near_below' => PetComparison::whereBetween('score', [max(0, $threshold - $band), $threshold - 1])->count(),
            'near_above' => PetComparison::whereBetween('score', [$threshold, $threshold + $band])->count(),
            'above' => PetComparison::where('score', '>', $threshold + $band)->count(),
        ];
    }

    /**
     * Count existing comparisons grouped around the display-gate match value.
     *
     * @return array{below: int, near_below: int, near_above: int, above: int}
     */
    private function matchDistribution(int $threshold): array
    {
        $band = 10;

        return [
            'below' => PetComparison::where('match', '<', max(0, $threshold - $band))->count(),
            'near_below' => PetComparison::whereBetween('match', [max(0, $threshold - $band), $threshold - 1])->count(),
            'near_above' => PetComparison::whereBetween('match', [$threshold, min(100, $threshold + $band)])->count(),
            'above' => PetComparison::where('match', '>', min(100, $threshold + $band))->count(),
        ];
    }
}
