<?php

namespace App\Http\Controllers;

use App\Models\FoundPet;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class TinderFoundController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        // ...
    }

    public function index(Request $request)
    {
        $this->seoManager->apply('Swiper de Mascotas Encontradas y Retenidas', asset('/storage/site/opengraph/listado-encontradas.png'));

        return view('tinder.found');
    }

    public function fetch(Request $request)
    {
        $status = 'found';

        $petSpecies = $request->get('pet_species', null);
        $page = (int) $request->get('page', 1);
        $pageSize = (int) $request->get('page_size', 10);

        logger()->info("Found Pets Listing Feching Page: SPECIES={$petSpecies} PAGE={$page} PAGE_SIZE={$pageSize}");

        // Generate a unique cache key based on request parameters
        $cacheKey = "found_pets:species_{$petSpecies}:page_{$page}:page_size_{$pageSize}";

        // Attempt to retrieve cached results
        $resultPets = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($petSpecies, $page, $pageSize, $status) {
            $petsQuery = FoundPet::query()
                ->with('petable', 'location')
                ->where('status', PostStatus::ACTIVE->value)
                ->orderBy('heartbeats', 'desc')
                ->orderBy('created_at', 'desc');

            if ($petSpecies !== Species::ANY->value) {
                $petsQuery->where('species', $petSpecies);
            }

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
