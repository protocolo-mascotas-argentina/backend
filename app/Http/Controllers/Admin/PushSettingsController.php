<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PushDeliveryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePushSettingsRequest;
use App\Models\PushDelivery;
use App\Services\Push\PushGate;
use App\Settings\PushSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use NotificationChannels\WebPush\PushSubscription;

/**
 * The Web Push switch and cap, a test push for staff, and how pushes fare.
 */
class PushSettingsController extends Controller
{
    public function index(Request $request, PushSettings $settings, PushGate $gate): View
    {
        $this->authorize('system');

        $since = now()->subDays(7);
        $lastWeek = PushDelivery::query()->where('created_at', '>=', $since);

        return view('admin.push.index', [
            'settings' => $settings,
            'configured' => $gate->isConfigured(),
            'ownDevices' => $request->user()->pushSubscriptions()->count(),
            'recent' => PushDelivery::query()->with('user:id,name')->latest('id')->limit(20)->get(),
            'stats' => [
                'subscriptions' => PushSubscription::query()->count(),
                'subscribers' => PushSubscription::query()->distinct()->count('subscribable_id'),
                'sent' => (clone $lastWeek)->where('status', PushDeliveryStatus::Sent)->count(),
                'failed' => (clone $lastWeek)->where('status', PushDeliveryStatus::Failed)->count(),
                'capped' => (clone $lastWeek)->where('status', PushDeliveryStatus::Capped)->count(),
                'expired' => (int) (clone $lastWeek)->sum('devices_expired'),
                'clicked' => (clone $lastWeek)->whereNotNull('clicked_at')->count(),
            ],
        ]);
    }

    public function update(UpdatePushSettingsRequest $request, PushSettings $settings): RedirectResponse
    {
        $previous = $settings->toArray();

        $settings->enabled = $request->boolean('enabled');
        $settings->hourlyCap = (int) $request->validated('hourly_cap');
        $settings->save();

        activity()
            ->causedBy($request->user())
            ->withProperties(['from' => $previous, 'to' => $settings->toArray()])
            ->log('Ajustó los avisos al celular');

        return redirect()
            ->route('admin.push.index')
            ->with('success', 'Ajustes de avisos al celular guardados.');
    }

    public function test(Request $request, PushGate $gate): RedirectResponse
    {
        $this->authorize('system');

        $delivery = $gate->sendTest($request->user());

        return redirect()
            ->route('admin.push.index')
            ->with(
                $delivery instanceof PushDelivery ? 'success' : 'error',
                $delivery instanceof PushDelivery
                    ? 'Prueba enviada a tus dispositivos. Puede tardar unos segundos.'
                    : 'No hay dispositivos activados en tu cuenta o faltan las claves VAPID.',
            );
    }
}
