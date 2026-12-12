<?php

namespace App\Mcp\Tools;

use App\Models\AiUsageEvent;
use App\Services\PublicApi\AiUsageRecorder;
use App\Services\PublicApi\PublicPetQueryService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Search public lost, found, and seen pet posts on Misión Mascota (Argentina). Returns a compact, paginated list. Contact details are never exposed and coordinates are approximate (~1km). Use list_vocabulary to discover valid filter values. Content is in Spanish (es-AR).')]
class SearchPetsTool extends Tool
{
    protected string $name = 'search_pets';

    public function handle(Request $request, PublicPetQueryService $service, AiUsageRecorder $recorder): Response
    {
        $filters = $request->validate([
            'type' => ['sometimes', 'string', 'in:lost,found,seen'],
            'species' => ['sometimes', 'string', 'in:dog,cat'],
            'gender' => ['sometimes', 'string', 'in:M,F,U'],
            'province' => ['sometimes', 'string', 'max:100'],
            'city' => ['sometimes', 'string', 'max:100'],
            'date_from' => ['sometimes', 'date'],
            'date_to' => ['sometimes', 'date', 'after_or_equal:date_from'],
            'lat' => ['sometimes', 'numeric', 'between:-90,90', 'required_with:lng,radius_km'],
            'lng' => ['sometimes', 'numeric', 'between:-180,180', 'required_with:lat,radius_km'],
            'radius_km' => ['sometimes', 'numeric', 'min:0', 'max:500', 'required_with:lat,lng'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $recorder->record(AiUsageEvent::CHANNEL_MCP, 'search_pets', request()?->ip(), $filters);

        $results = $service->paginate($filters);

        $pets = collect($results->items())
            ->map(fn (Model $post): array => $this->compact($post, $service))
            ->all();

        return Response::json([
            'pets' => $pets,
            'pagination' => [
                'total' => $results->total(),
                'per_page' => $results->perPage(),
                'current_page' => $results->currentPage(),
                'last_page' => $results->lastPage(),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function compact(Model $post, PublicPetQueryService $service): array
    {
        $pet = $post->petable;
        $location = $post->location;

        return [
            'id' => $post->petable_id,
            'type' => $service->typeOf($post),
            'species' => $pet?->species === 'C' ? 'cat' : ($pet?->species === 'D' ? 'dog' : null),
            'pet_name' => $post->pet_name,
            'city' => $location?->city,
            'province' => $location?->state,
            'event_at' => $service->eventDateOf($post)?->format('Y-m-d'),
            'url' => $post->petable_id ? route('pet.profile', $post->petable_id) : null,
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()->description('The list to read: lost, found, or seen. When your user (the human you are chatting with) found or saw a pet and wants to know who is looking for it, read lost; when your user lost their pet, read found and seen.'),
            'species' => $schema->string()->description('Animal species: dog or cat.'),
            'gender' => $schema->string()->description('Gender: M (male), F (female), or U (undetermined).'),
            'province' => $schema->string()->description('Argentine province, e.g. "Buenos Aires".'),
            'city' => $schema->string()->description('City or locality name.'),
            'date_from' => $schema->string()->description('Only posts on or after this date (YYYY-MM-DD).'),
            'date_to' => $schema->string()->description('Only posts on or before this date (YYYY-MM-DD).'),
            'lat' => $schema->number()->description('Latitude for geographic search. Requires lng and radius_km.'),
            'lng' => $schema->number()->description('Longitude for geographic search. Requires lat and radius_km.'),
            'radius_km' => $schema->number()->description('Search radius in kilometers (max 500). Requires lat and lng.'),
            'page' => $schema->integer()->description('Page number (default 1).'),
            'per_page' => $schema->integer()->description('Results per page (default 20, max 50).'),
        ];
    }
}
