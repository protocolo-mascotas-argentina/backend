<?php

namespace App\Http\Controllers;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\Zone;
use App\Services\Sponsors\ZoneResolver;
use App\Utils\Enums\PostStatus;
use App\Utils\SEO\SEOManager;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Public page for a canonical zone: what is currently reported around here.
 *
 * Posts are matched by re-resolving each location through the zone resolver, so
 * a neighbourhood report is listed under its own zone once that zone exists
 * instead of staying under the parent city.
 */
class ZoneController extends Controller
{
    private const PER_TYPE_LIMIT = 12;

    public function __construct(
        private ZoneResolver $zoneResolver,
        private SEOManager $seoManager,
    ) {}

    public function show(Zone $zone): View
    {
        abort_unless($zone->is_active, 404);

        $this->seoManager->apply(__('sponsors.zone_page.title', ['zone' => $zone->name]));

        $groups = collect([
            ['label' => __('sponsors.zone_page.lost'), 'posts' => $this->postsFor(LostPet::query(), $zone)],
            ['label' => __('sponsors.zone_page.found'), 'posts' => $this->postsFor(FoundPet::query(), $zone)],
            ['label' => __('sponsors.zone_page.seen'), 'posts' => $this->postsFor(SeenPet::query(), $zone)],
        ])->filter(fn (array $group): bool => $group['posts']->isNotEmpty())->values();

        return view('zones.show', [
            'zone' => $zone,
            'groups' => $groups,
        ]);
    }

    /**
     * @param  Builder<LostPet>|Builder<FoundPet>|Builder<SeenPet>  $query
     * @return SupportCollection<int, LostPet|FoundPet|SeenPet>
     */
    private function postsFor(Builder $query, Zone $zone): SupportCollection
    {
        /** @var Collection<int, LostPet|FoundPet|SeenPet> $posts */
        $posts = $query
            ->with(['petable', 'location'])
            ->where('status', PostStatus::ACTIVE->value)
            ->whereHas('location', fn (Builder $locationQuery) => $locationQuery
                ->where('zone', $zone->name)
                ->orWhere('city', $zone->name)
                ->orWhere('state', $zone->name)
            )
            ->latest('created_at')
            ->limit(self::PER_TYPE_LIMIT * 3)
            ->get();

        return $posts
            ->filter(fn ($post): bool => $this->zoneResolver->locationBelongsTo($post->location, $zone))
            ->take(self::PER_TYPE_LIMIT)
            ->values();
    }
}
