<?php

namespace App\Http\Controllers;

use App\Services\Community\CommunityMembers;
use App\Services\Feed\PetWallFeed;
use App\Services\Feed\WallFilters;
use App\Services\Feed\WeeklyReunionsFeed;
use App\Utils\SEO\SEOManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __construct(
        private SEOManager $seoManager,
        private PetWallFeed $wallFeed,
        private WeeklyReunionsFeed $weeklyReunions,
        private CommunityMembers $communityMembers,
    ) {}

    /**
     * Minimal front door: the wall of recent cases and one way into the app.
     */
    public function index(Request $request): View
    {
        $this->applySeo();

        $filters = WallFilters::fromRequest($request);
        $sightings = $this->wallFeed->recentSightings($filters);

        [$posts, $nextCursor] = $this->wallFeed->chunk(null, PetWallFeed::PER_PAGE, $filters, $sightings->pluck('id')->all());

        return view('home.minimal', [
            'posts' => $posts,
            'sightings' => $sightings,
            'filters' => $filters,
            'showFilters' => $filters->isFiltered() || $posts->isNotEmpty() || $sightings->isNotEmpty(),
            'isEmpty' => $posts->isEmpty() && $sightings->isEmpty(),
            'nextCursor' => $nextCursor !== null ? $this->wallFeed->encodeCursor($nextCursor) : null,
        ]);
    }

    /**
     * The full landing: header, community, weekly reunions and the wall.
     */
    public function full(Request $request): View
    {
        $this->applySeo();

        [$posts, $nextCursor] = $this->wallFeed->chunk(null);

        return view('home.index', [
            'posts' => $posts,
            'nextCursor' => $nextCursor !== null ? $this->wallFeed->encodeCursor($nextCursor) : null,
            'counts' => $this->wallFeed->activeCounts(),
            'reunions' => $this->weeklyReunions->recent(),
            'membersCount' => $this->communityMembers->count(),
            'memberFaces' => $this->communityMembers->faces(),
        ]);
    }

    /**
     * Next chunk of the public wall, rendered server-side for infinite scroll.
     *
     * The front door asks with `front=1`: its saved filters apply and the
     * recent sightings strip stays out of the wall. Without a cursor it also
     * gets the strip again, for when the visitor changes a filter.
     */
    public function feed(Request $request): JsonResponse
    {
        $cursor = $this->wallFeed->decodeCursor((string) $request->get('cursor', ''));
        $front = $request->boolean('front');

        $filters = $front ? WallFilters::fromRequest($request) : WallFilters::none();
        $sightings = $front ? $this->wallFeed->recentSightings($filters) : collect();

        [$posts, $nextCursor] = $this->wallFeed->chunk($cursor, PetWallFeed::PER_PAGE, $filters, $sightings->pluck('id')->all());

        $html = '';
        foreach ($posts as $post) {
            $html .= view('home.partials._tile', ['post' => $post])->render();
        }

        $payload = [
            'html' => $html,
            'cursor' => $nextCursor !== null ? $this->wallFeed->encodeCursor($nextCursor) : null,
            'done' => $nextCursor === null,
        ];

        if ($front && $cursor === null) {
            $payload['sightings'] = view('home.partials._recent-sightings', ['sightings' => $sightings])->render();
        }

        return response()->json($payload);
    }

    private function applySeo(): void
    {
        $title = 'Misión Mascota - Red de ayuda a mascotas perdidas en Argentina';
        $description = 'Mirá las mascotas perdidas, encontradas y avistadas más recientes en Argentina '
            .'y reportá tu caso en segundos.';
        $image = asset('/storage/site/opengraph/poster-studio.jpg');

        $this->seoManager->apply($title, $image, $description);
    }
}
