<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Feed\WallFilters;
use App\Utils\Enums\PostStatus;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class ListingSeenController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        // ...
    }

    public function index(Request $request)
    {
        $this->seoManager->apply('Listado Mascotas Avistadas', asset('/storage/site/opengraph/listado-avistadas.png'));

        $user = Auth::user();

        if (! is_null($user)) {
            activity()
                ->causedBy($user)
                ->withProperties([
                    'type' => 'info',
                ])
                ->log('visitó el catálogo de mascotas avistadas');
        }

        return view('listings.seen', [
            'filters' => WallFilters::fromRequest($request),
        ]);
    }

    public function fetch(Request $request)
    {
        $status = 'seen';

        $filters = WallFilters::fromRequest($request);
        $page = (int) $request->get('page', 1);
        $pageSize = (int) $request->get('page_size', 10);

        logger()->info("Seen Pets Listing Feching Page: FILTERS={$filters->cacheKey()} PAGE={$page} PAGE_SIZE={$pageSize}");

        // Generate a unique cache key based on request parameters
        $cacheKey = "seen_pets:v3:{$filters->cacheKey()}:page_{$page}:page_size_{$pageSize}";

        // Attempt to retrieve cached results
        $resultPets = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($filters, $page, $pageSize, $status) {
            $petsQuery = SeenPet::query()
                ->with('petable', 'location')
                ->whereHasMorph('petable', [Pet::class])
                ->where('status', PostStatus::ACTIVE->value)
                ->orderBy('created_at', 'desc');

            $filters->apply($petsQuery);

            // Paginate results
            $pets = $petsQuery
                ->skip(($page - 1) * $pageSize)
                ->take($pageSize)
                ->get();

            // Map the pets to include necessary details
            return $pets->map(function ($pet) use ($status) {
                $link = route('pet.profile', $pet->petable_id);

                return [
                    'id' => $pet->petable_id,
                    'post_id' => $pet->id,
                    'name' => $pet->pet_name ?? 'S/N',
                    'status' => $status,
                    'details' => $pet->petable->getGenderEmoji().' '.$pet->petable->getGenderText(),
                    'story' => $pet->getStory(),
                    'picture' => $pet->getPictureURL(),
                    'thumbnail' => $pet->getThumbnailURL(),
                    'collarDescription' => $pet->petable->viewedThrough($pet)->publicCollarSummary() ?? 'Sin Collar',
                    'link' => $link,
                    'area' => $pet->location->friendly_area,
                    'runtime' => intval($pet->seen_at->diffInDays()),
                    'seen_at' => $pet->seen_at,
                ];
            });
        });

        return response()->json([
            'success' => true,
            'pets' => $resultPets->toArray(),
            'page_size' => $pageSize,
            'current_page' => $page,
            'has_more' => $resultPets->count() === $pageSize,
        ]);
    }
}
