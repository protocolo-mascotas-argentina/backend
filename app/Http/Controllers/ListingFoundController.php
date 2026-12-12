<?php

namespace App\Http\Controllers;

use App\Models\FoundPet;
use App\Models\Pet;
use App\Services\Feed\WallFilters;
use App\Utils\Enums\FoundPetCareFlag;
use App\Utils\Enums\PostStatus;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ListingFoundController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        // ...
    }

    public function index(Request $request)
    {
        $this->seoManager->apply('Listado Mascotas Encontradas y Retenidas', asset('/storage/site/opengraph/listado-encontradas.png'));

        $user = auth()->user();

        if (! is_null($user)) {
            activity()
                ->causedBy($user)
                ->withProperties([
                    'type' => 'info',
                ])
                ->log('visitó el catálogo de mascotas en tránsito');
        }

        return view('listings.found', [
            'filters' => WallFilters::fromRequest($request),
        ]);
    }

    public function fetch(Request $request)
    {
        $status = 'found';

        $filters = WallFilters::fromRequest($request);
        $page = (int) $request->get('page', 1);
        $pageSize = (int) $request->get('page_size', 10);

        logger()->info("Found Pets Listing Feching Page: FILTERS={$filters->cacheKey()} PAGE={$page} PAGE_SIZE={$pageSize}");

        // Generate a unique cache key based on request parameters
        $cacheKey = "found_pets:v3:{$filters->cacheKey()}:page_{$page}:page_size_{$pageSize}";

        // Attempt to retrieve cached results
        $resultPets = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($filters, $page, $pageSize, $status) {
            $petsQuery = FoundPet::query()
                ->with('petable', 'location')
                ->whereHasMorph('petable', [Pet::class])
                ->where('status', PostStatus::ACTIVE->value)
                ->orderBy('heartbeats', 'desc')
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
                    'runtime' => intval($pet->found_at->diffInDays()),
                    'found_at' => $pet->found_at,
                    'care_flags' => array_map(fn (FoundPetCareFlag $flag): array => [
                        'flag' => $flag->value,
                        'label' => $flag->emoji().' '.mb_strtoupper($flag->label()),
                    ], $pet->activeCareFlags()),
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
