<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\V1\PetMatchRequest;
use App\Http\Requests\API\V1\PetSearchRequest;
use App\Http\Resources\PublicPetResource;
use App\Models\AiUsageEvent;
use App\Models\Pet;
use App\Services\PublicApi\AgentPetMatch;
use App\Services\PublicApi\PublicPetQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicPetController extends Controller
{
    public function __construct(private PublicPetQueryService $service) {}

    /**
     * List public lost/found/seen pet posts for external AI and integrations.
     */
    public function index(PetSearchRequest $request): AnonymousResourceCollection
    {
        $posts = $this->service->paginate($request->filters());

        return PublicPetResource::collection($posts);
    }

    /**
     * Show a single public pet post by Pet id.
     */
    public function show(Pet $pet): JsonResponse|PublicPetResource
    {
        $post = $this->service->findByPet($pet);

        if ($post === null) {
            return response()->json(['message' => 'Pet not found or not public.'], 404);
        }

        return new PublicPetResource($post);
    }

    /**
     * Rank public cases against one pet an AI agent describes. GET works too,
     * for agents whose fetch tool can't POST.
     */
    public function match(PetMatchRequest $request, AgentPetMatch $matcher): JsonResponse
    {
        abort_unless(AgentPetMatch::enabled(), 404);

        if (($retryAfter = $matcher->retryAfter($request->ip())) !== null) {
            return response()->json(['message' => 'Too many searches from this address. Try again later.'], 429, ['Retry-After' => $retryAfter]);
        }

        return response()->json($matcher->search($request->matchQuery(), AiUsageEvent::CHANNEL_API, $request->ip(), $request->userAgent()));
    }

    /**
     * Vocabulary for building valid queries.
     */
    public function meta(): JsonResponse
    {
        return response()->json([
            'types' => PublicPetQueryService::TYPES,
            'species' => ['dog', 'cat'],
            'genders' => ['M' => 'macho', 'F' => 'hembra', 'U' => 'indeterminado'],
            'statuses' => ['active', 'reunited'],
            'provinces' => array_values(config('biz.geo.states', [])),
            'per_page_max' => 50,
            ...(AgentPetMatch::enabled() ? ['match' => AgentPetMatch::vocabulary()] : []),
        ]);
    }
}
