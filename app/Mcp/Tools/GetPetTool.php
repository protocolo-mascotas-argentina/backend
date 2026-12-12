<?php

namespace App\Mcp\Tools;

use App\Http\Resources\PublicPetResource;
use App\Mcp\Tools\Concerns\AttachesPetPhotos;
use App\Models\AiUsageEvent;
use App\Models\Pet;
use App\Services\PublicApi\AiUsageRecorder;
use App\Services\PublicApi\PublicPetQueryService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Get the full public details of a single pet post on Misión Mascota by its numeric pet id (as returned by search_pets). Contact details are never exposed and coordinates are approximate (~1km). Its photo comes attached as an image: show that exact image, never one found by searching the web. Returns an error if the pet does not exist or is not public.')]
class GetPetTool extends Tool
{
    use AttachesPetPhotos;

    protected string $name = 'get_pet';

    public function handle(Request $request, PublicPetQueryService $service, AiUsageRecorder $recorder): Response|ResponseFactory
    {
        $validated = $request->validate([
            'id' => ['required', 'integer', 'min:1'],
        ]);

        $recorder->record(AiUsageEvent::CHANNEL_MCP, 'get_pet', request()?->ip());

        $pet = Pet::find($validated['id']);

        if ($pet === null) {
            return Response::error('No pet found with that id.');
        }

        $post = $service->findByPet($pet);

        if ($post === null) {
            return Response::error('That pet exists but is not publicly available.');
        }

        $shape = (new PublicPetResource($post))->resolve();

        return Response::make([Response::json($shape), ...$this->petPhotos([$shape])]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()
                ->description('The numeric pet id (the "id" field from search_pets results).')
                ->required(),
        ];
    }
}
