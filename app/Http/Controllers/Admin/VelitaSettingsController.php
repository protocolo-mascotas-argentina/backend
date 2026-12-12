<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateVelitaSettingsRequest;
use App\Models\PostVelita;
use App\Settings\VelitaSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The switch and the timings of velitas, with a glance at how they're used.
 */
class VelitaSettingsController extends Controller
{
    public function index(VelitaSettings $settings): View
    {
        $this->authorize('system');

        return view('admin.velitas.index', [
            'settings' => $settings,
            'stats' => [
                'litNow' => PostVelita::query()->lit()->count(),
                'casesLitNow' => PostVelita::query()->fromSub(PostVelita::query()->lit()->select(['post_type', 'post_id'])->distinct(), 'lit_cases')->count(),
                'lastDay' => PostVelita::query()->where('lit_at', '>=', now()->subDay())->count(),
                'total' => PostVelita::query()->count(),
            ],
        ]);
    }

    public function update(UpdateVelitaSettingsRequest $request, VelitaSettings $settings): RedirectResponse
    {
        $previous = $settings->toArray();

        $settings->enabled = $request->boolean('enabled');
        $settings->burnHours = (int) $request->validated('burn_hours');
        $settings->cooldownHours = (int) $request->validated('cooldown_hours');
        $settings->bumpHours = (int) $request->validated('bump_hours');
        $settings->networkEnabled = $request->boolean('network_enabled');
        $settings->networkThreshold = (int) $request->validated('network_threshold', $settings->networkThreshold);
        $settings->networkBumpHours = (int) $request->validated('network_bump_hours', $settings->networkBumpHours);
        $settings->networkBurnHours = (int) $request->validated('network_burn_hours', $settings->networkBurnHours);
        $settings->save();

        activity()
            ->causedBy($request->user())
            ->withProperties(['from' => $previous, 'to' => $settings->toArray()])
            ->log('Ajustó las velitas');

        return redirect()
            ->route('admin.velitas.index')
            ->with('success', 'Ajustes de velitas guardados.');
    }
}
