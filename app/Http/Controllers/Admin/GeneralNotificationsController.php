<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGeneralNotificationRequest;
use App\Models\GeneralNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Community-wide bell notices. One row here reaches every user, so it is kept
 * behind the `system` permission.
 */
class GeneralNotificationsController extends Controller
{
    public function index(): View
    {
        $this->authorize('system');

        return view('admin.general-notifications.index', [
            'notifications' => GeneralNotification::query()
                ->with('author')
                ->orderByDesc('published_at')
                ->paginate(20),
        ]);
    }

    public function store(StoreGeneralNotificationRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $notification = GeneralNotification::create([
            'type' => NotificationType::Announcement,
            'title' => $validated['title'],
            'body' => $validated['body'] ?? null,
            'url' => $validated['url'] ?? null,
            'published_at' => $validated['published_at'] ?? now(),
            'expires_at' => $validated['expires_at'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        activity()
            ->causedBy($request->user())
            ->performedOn($notification)
            ->log('Publicó un aviso general para toda la comunidad');

        return redirect()
            ->route('admin.general-notifications.index')
            ->with('success', 'Aviso general publicado.');
    }

    public function destroy(GeneralNotification $generalNotification): RedirectResponse
    {
        $this->authorize('system');

        $generalNotification->delete();

        return redirect()
            ->route('admin.general-notifications.index')
            ->with('success', 'Aviso general dado de baja.');
    }
}
