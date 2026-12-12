<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Link;
use App\Utils\Enums\LinkPlatform;
use App\Utils\Enums\LinkStatus;
use App\Utils\Enums\LinkVisibility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Review queue for external links that the allowlist could not clear on its
 * own. Nothing reaches a visitor from an unknown domain until someone here
 * approves it.
 */
class LinkModerationController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'can:add links']);
    }

    public function index(Request $request): View
    {
        $status = LinkStatus::tryFrom((string) $request->query('status')) ?? LinkStatus::UNVERIFIED;
        $platform = LinkPlatform::tryFrom((string) $request->query('platform'));
        $term = trim((string) $request->query('q', ''));

        $links = Link::query()
            ->with(['linkable.petable', 'creator', 'reviewer'])
            ->where('status', $status->value)
            ->when($platform !== null, fn ($query) => $query->where('platform', $platform->value))
            ->when($term !== '', fn ($query) => $query->where(function ($inner) use ($term) {
                $inner->where('url', 'like', "%{$term}%")
                    ->orWhere('name', 'like', "%{$term}%");
            }))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.links.index', [
            'links' => $links,
            'status' => $status,
            'statuses' => LinkStatus::cases(),
            'platform' => $platform,
            'platforms' => LinkPlatform::cases(),
            'term' => $term,
            'counts' => $this->countsByStatus(),
        ]);
    }

    public function approve(Link $link): RedirectResponse
    {
        $this->review($link, LinkStatus::SAFE, LinkVisibility::VISIBILITY_PUBLIC, 'aprobó');

        return back()->with('links_status', "Enlace a {$link->destinationHost()} publicado.");
    }

    public function reject(Link $link): RedirectResponse
    {
        $this->review($link, LinkStatus::UNSAFE, LinkVisibility::VISIBILITY_PRIVATE, 'rechazó');

        return back()->with('links_status', "Enlace a {$link->destinationHost()} rechazado.");
    }

    public function flag(Link $link): RedirectResponse
    {
        $this->review($link, LinkStatus::FLAGGED, LinkVisibility::VISIBILITY_PRIVATE, 'reportó');

        return back()->with('links_status', "Enlace a {$link->destinationHost()} marcado como reportado.");
    }

    public function destroy(Link $link): RedirectResponse
    {
        $host = $link->destinationHost();

        $this->logOnCase($link, "eliminó el enlace externo a {$host}");

        $link->delete();

        return back()->with('links_status', "Enlace a {$host} eliminado.");
    }

    private function review(Link $link, LinkStatus $status, LinkVisibility $visibility, string $verb): void
    {
        $link->fill([
            'status' => $status,
            'visibility' => $visibility,
            'reviewed_at' => now(),
            'reviewed_by_user_id' => auth()->id(),
        ])->save();

        $this->logOnCase($link, "{$verb} el enlace externo a {$link->destinationHost()}");
    }

    private function logOnCase(Link $link, string $description): void
    {
        $post = $link->linkable;

        if ($post === null) {
            return;
        }

        activity()
            ->causedBy(auth()->user())
            ->performedOn($post)
            ->withProperties(['type' => 'info'])
            ->log($description);
    }

    /**
     * @return array<string, int>
     */
    private function countsByStatus(): array
    {
        return Link::query()
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($count) => (int) $count)
            ->all();
    }
}
