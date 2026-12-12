<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WebSearchIntent;
use App\Enums\WebSightingStatus;
use App\Http\Controllers\Controller;
use App\Models\WebSighting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebSightingsController extends Controller
{
    /** @var array<int, int> */
    private const PER_PAGE_OPTIONS = [20, 50, 100];

    private const DEFAULT_PER_PAGE = 20;

    public function index(Request $request): View
    {
        $this->authorize('manage posts');

        $status = WebSightingStatus::tryFrom((string) $request->get('status', 'pending'))
            ?? WebSightingStatus::Pending;

        $intent = WebSearchIntent::tryFrom((string) $request->get('intent', ''));

        $items = WebSighting::query()
            ->with(['pet.lostPet.location', 'pet.foundPet', 'pet.seenPet'])
            ->where('status', $status->value)
            ->when($intent, fn ($query) => $query->where('intent', $intent->value))
            ->orderByDesc('confidence')
            ->orderByDesc('created_at')
            ->paginate($this->resolvePerPage($request))
            ->withQueryString();

        $stats = [
            'pending' => WebSighting::where('status', WebSightingStatus::Pending->value)->count(),
            'confirmed' => WebSighting::where('status', WebSightingStatus::Confirmed->value)->count(),
            'rejected' => WebSighting::where('status', WebSightingStatus::Rejected->value)->count(),
        ];

        return view('admin.web-sightings.index', [
            'items' => $items,
            'status' => $status,
            'stats' => $stats,
            'intent' => $intent,
            'intents' => WebSearchIntent::cases(),
            'perPage' => $this->resolvePerPage($request),
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', (string) self::DEFAULT_PER_PAGE);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::DEFAULT_PER_PAGE;
    }

    public function confirm(Request $request, WebSighting $webSighting): RedirectResponse
    {
        return $this->review($request, $webSighting, WebSightingStatus::Confirmed, 'Candidato confirmado.');
    }

    public function reject(Request $request, WebSighting $webSighting): RedirectResponse
    {
        return $this->review($request, $webSighting, WebSightingStatus::Rejected, 'Candidato descartado.');
    }

    private function review(Request $request, WebSighting $webSighting, WebSightingStatus $status, string $message): RedirectResponse
    {
        $this->authorize('manage posts');

        $webSighting->update([
            'status' => $status,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return redirect()
            ->route('admin.web-sightings.index', ['status' => WebSightingStatus::Pending->value])
            ->with('status', $message);
    }
}
