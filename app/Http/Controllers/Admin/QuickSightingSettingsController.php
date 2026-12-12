<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateQuickSightingSettingsRequest;
use App\Services\QuickSighting\SightingFunnel;
use App\Settings\QuickSightingSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The switch of the new quick sighting follow-up page, next to the funnel it
 * is meant to move.
 */
class QuickSightingSettingsController extends Controller
{
    public function index(QuickSightingSettings $settings, SightingFunnel $funnel): View
    {
        $this->authorize('system');

        return view('admin.quick-sighting-settings.index', [
            'settings' => $settings,
            'funnel' => $funnel->counts(),
        ]);
    }

    public function update(UpdateQuickSightingSettingsRequest $request, QuickSightingSettings $settings): RedirectResponse
    {
        $previous = $settings->toArray();

        $settings->liveFollowupV2 = $request->boolean('live_followup_v2');
        $settings->delayMinutes = (int) $request->validated('delay_minutes');
        $settings->save();

        activity()
            ->causedBy($request->user())
            ->withProperties(['from' => $previous, 'to' => $settings->toArray()])
            ->log('Ajustó el seguimiento de avistajes rápidos');

        return redirect()
            ->route('admin.quick-sighting-settings.index')
            ->with('success', 'Ajustes del seguimiento de avistajes guardados.');
    }
}
