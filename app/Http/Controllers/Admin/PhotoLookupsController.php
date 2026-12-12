<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NotifyPhotoLookupRequest;
use App\Models\AiUsage;
use App\Models\PhotoLookup;
use App\Services\Notifications\UserNotifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Staff view of the "buscar por foto" beta: who searched, what they uploaded,
 * what came back, and what it cost. Searches with few results are the ones
 * the page promised to keep an eye on, so they can be followed up by hand.
 */
class PhotoLookupsController extends Controller
{
    public function index(Request $request): View
    {
        $onlyFew = $request->boolean('pocas');

        $lookups = PhotoLookup::query()
            ->with('user')
            ->when($onlyFew, fn ($query) => $query->fewResults())
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.photo-lookups.index', [
            'lookups' => $lookups,
            'onlyFew' => $onlyFew,
            'stats' => [
                'total' => PhotoLookup::query()->count(),
                'month' => PhotoLookup::query()->countedInMonth(now())->count(),
                'few' => PhotoLookup::query()->fewResults()->count(),
                'cost' => (float) AiUsage::query()->where('context', 'photo_lookup')->sum('cost'),
            ],
        ]);
    }

    public function notify(NotifyPhotoLookupRequest $request, PhotoLookup $photoLookup, UserNotifier $notifier): RedirectResponse
    {
        $body = $request->filled('message')
            ? (string) $request->input('message')
            : 'Encontramos publicaciones que podrían ser la mascota que buscaste por foto. Revisalas y, si todavía no lo hiciste, publicá tu caso.';

        $sent = $notifier->send(
            $photoLookup->user,
            NotificationType::MatchDetected,
            'Novedades de tu búsqueda por foto',
            $body,
            route('photo-lookup.show', $photoLookup),
        );

        if (! $sent) {
            return redirect()->back()->with('error', 'La persona tiene desactivadas las notificaciones de posibles similitudes para revisar.');
        }

        $photoLookup->update(['notified_at' => now()]);

        activity()
            ->causedBy($request->user())
            ->performedOn($photoLookup)
            ->withProperties(['type' => 'info'])
            ->log('notificó a quien hizo una búsqueda por foto');

        return redirect()->back()->with('success', 'Notificación enviada.');
    }
}
