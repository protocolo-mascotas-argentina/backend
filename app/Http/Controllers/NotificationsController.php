<?php

namespace App\Http\Controllers;

use App\Services\Notifications\NotificationCenter;
use App\Services\Notifications\NotificationItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationsController extends Controller
{
    public function __construct(private readonly NotificationCenter $center) {}

    /**
     * Full history page, linked from the bell dropdown footer.
     */
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'items' => $this->center->feed($request->user(), 50),
            'unreadCount' => $this->center->unreadCount($request->user()),
        ]);
    }

    /**
     * Payload the bell polls: unread count plus the latest few items.
     */
    public function feed(Request $request): JsonResponse
    {
        return response()->json($this->center->summary($request->user()));
    }

    public function markRead(Request $request, string $notification): JsonResponse
    {
        $found = $this->center->markRead($request->user(), $notification);

        if (! $found) {
            return response()->json(['message' => 'Aviso inexistente.'], 404);
        }

        return response()->json($this->center->summary($request->user()));
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        $this->center->markAllRead($request->user());

        if ($request->expectsJson()) {
            return response()->json($this->center->summary($request->user()));
        }

        return back()->with('success', 'Marcamos todos los avisos como leídos.');
    }

    /**
     * Marks the item read and forwards to whatever it points at.
     */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $user = $request->user();

        $target = $this->center->feed($user, 50)
            ->first(fn (NotificationItem $item): bool => $item->id === $notification);

        $this->center->markRead($user, $notification);

        $url = $target instanceof NotificationItem ? $target->url : null;

        return redirect($url ?? route('notifications.index'));
    }
}
