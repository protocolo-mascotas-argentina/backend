<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AiUsageContext;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateQuickSearchSettingsRequest;
use App\Models\AiUsage;
use App\Models\PetSearchDocument;
use App\Models\QuickSearch;
use App\Settings\QuickSearchSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Staff view of the "Búsqueda rápida" beta: what people typed (redacted), how
 * the parser read it, how long it took, what they rated, and the knobs that
 * decide who sees it and how results are weighed.
 */
class QuickSearchesController extends Controller
{
    public function index(QuickSearchSettings $settings): View
    {
        $searches = QuickSearch::query()
            ->with('user')
            ->latest('id')
            ->paginate(25);

        return view('admin.quick-searches.index', [
            'searches' => $searches,
            'settings' => $settings,
            'stats' => [
                'total' => QuickSearch::query()->count(),
                'today' => QuickSearch::query()->where('created_at', '>=', now()->startOfDay())->count(),
                'fallback' => QuickSearch::query()->where('fallback', true)->count(),
                'avg_latency' => (int) QuickSearch::query()->avg('latency_ms'),
                'documents' => PetSearchDocument::query()->count(),
                'embedded' => PetSearchDocument::query()->whereNotNull('vector')->count(),
                'cost' => (float) AiUsage::query()
                    ->whereIn('context', [AiUsageContext::QuickSearch->value, AiUsageContext::SearchIndex->value])
                    ->sum('cost'),
            ],
        ]);
    }

    public function show(QuickSearch $quickSearch): View
    {
        $quickSearch->load('user');

        return view('admin.quick-searches.show', [
            'search' => $quickSearch,
            'ratings' => collect($quickSearch->feedback ?? []),
        ]);
    }

    public function updateSettings(UpdateQuickSearchSettingsRequest $request, QuickSearchSettings $settings): RedirectResponse
    {
        $previous = $settings->toArray();

        $settings->audience = (string) $request->validated('audience');
        $settings->weightAttributes = (int) $request->validated('weight_attributes');
        $settings->weightText = (int) $request->validated('weight_text');
        $settings->weightDistance = (int) $request->validated('weight_distance');
        $settings->weightRecency = (int) $request->validated('weight_recency');
        $settings->weightPhoto = (int) $request->validated('weight_photo');
        $settings->weightAccessories = (int) $request->validated('weight_accessories');
        $settings->save();

        activity()
            ->causedBy($request->user())
            ->withProperties(['from' => $previous, 'to' => $settings->toArray()])
            ->log('Ajustó la búsqueda rápida');

        return redirect()
            ->route('admin.quick-searches.index')
            ->with('success', 'Ajustes guardados.');
    }
}
