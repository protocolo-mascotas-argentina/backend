<?php

namespace App\Mcp\Tools;

use App\Models\AiUsageEvent;
use App\Services\PublicApi\AgentPetMatch;
use App\Services\PublicApi\AiUsageRecorder;
use App\Services\PublicApi\PublicPetQueryService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('List the valid filter values for search_pets on Misión Mascota: post types, species, genders, statuses, and the Argentine provinces. Call this first when building a search query.')]
class ListVocabularyTool extends Tool
{
    protected string $name = 'list_vocabulary';

    public function handle(Request $request, AiUsageRecorder $recorder): Response
    {
        $recorder->record(AiUsageEvent::CHANNEL_MCP, 'list_vocabulary', request()?->ip());

        return Response::json([
            'types' => PublicPetQueryService::TYPES,
            'species' => ['dog', 'cat'],
            'genders' => ['M' => 'macho', 'F' => 'hembra', 'U' => 'indeterminado'],
            'statuses' => ['active', 'reunited'],
            'provinces' => array_values(config('biz.geo.states', [])),
            'per_page_max' => 50,
            ...(AgentPetMatch::enabled() ? ['match' => AgentPetMatch::vocabulary()] : []),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
