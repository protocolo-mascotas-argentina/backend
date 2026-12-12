<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\MobileApp\StoreAppCarriesRequest;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PostNetworkBump;
use App\Services\MobileApp\CarryReceipts;
use App\Services\Velitas\Velitas;
use App\Settings\MobileAppSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Phones handing over the carry receipts they hold (a case with a post here
 * passed hand to hand) and the meeting receipts that let carriers count.
 * They light network velitas (mm-mobile docs/spread.md). Switch:
 * MobileAppSettings::acceptCarries; lighting: VelitaSettings::networkEnabled.
 */
class AppSpreadController extends Controller
{
    public const int MAX_STATUS = 100;

    public function store(StoreAppCarriesRequest $request, MobileAppSettings $settings, CarryReceipts $carries): JsonResponse
    {
        abort_unless($settings->acceptCarries, 503, 'El sitio no está recibiendo constancias de la red ahora.');

        /** @var list<array{t: string, s: string}> $meetings */
        $meetings = array_values((array) $request->validated('meetings', []));
        /** @var list<array{t: string, g: string, r: string}> $list */
        $list = array_values((array) $request->validated('carries', []));

        return response()->json($carries->accept($meetings, $list));
    }

    /**
     * What the network did for some posts, as their pages already show it:
     * network velitas burning and the last network bump. A phone asks about
     * the posts it passed on, to tell its owner which ones went up the wall.
     * No key travels. Empty while network velitas are off.
     */
    public function status(Request $request, Velitas $velitas): JsonResponse
    {
        $data = $request->validate([
            'pets' => ['required', 'array', 'max:'.self::MAX_STATUS],
            'pets.*' => ['integer', 'min:1'],
        ]);

        if (! $velitas->networkEnabled()) {
            return response()->json(['pets' => (object) []]);
        }

        $posts = Pet::query()
            ->with(['lostPet', 'foundPet'])
            ->whereIn('id', array_unique(array_map('intval', $data['pets'])))
            ->get()
            ->map(fn (Pet $pet) => $pet->lostPet ?? $pet->foundPet)
            ->filter(fn ($post): bool => $post instanceof LostPet || $post instanceof FoundPet)
            ->values();

        if ($posts->isEmpty()) {
            return response()->json(['pets' => (object) []]);
        }

        $lit = $velitas->networkLitCounts($posts);
        $bumps = PostNetworkBump::query()
            ->where(function ($q) use ($posts) {
                foreach ($posts->groupBy(fn ($post) => $post->getMorphClass()) as $type => $group) {
                    $q->orWhere(fn ($q) => $q->where('post_type', $type)->whereIn('post_id', $group->map->getKey()->all()));
                }
            })
            ->get()
            ->keyBy(fn (PostNetworkBump $bump): string => $bump->post_type.':'.$bump->post_id);

        $out = [];
        foreach ($posts as $post) {
            $key = Velitas::key($post);
            $out[(string) $post->petable_id] = [
                'lit' => $lit[$key] ?? 0,
                'bumped_at' => $bumps->get($key)?->bumped_at?->toIso8601String(),
            ];
        }

        return response()->json(['pets' => (object) $out]);
    }
}
