<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateNotificationPreferencesRequest;
use App\Services\Notifications\NotificationPreferences;
use Illuminate\Http\RedirectResponse;

class NotificationPreferencesController extends Controller
{
    public function __construct(private readonly NotificationPreferences $preferences) {}

    /**
     * Save the bell settings panel. Types left at the default keep no row.
     */
    public function update(UpdateNotificationPreferencesRequest $request): RedirectResponse
    {
        $this->preferences->sync($request->user(), $request->choices());

        return redirect()
            ->to(route('profile.edit').'#notifications')
            ->with('success', 'Preferencias de avisos actualizadas.');
    }
}
