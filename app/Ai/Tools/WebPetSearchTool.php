<?php

namespace App\Ai\Tools;

use App\Services\WebSearch\WebSearchHitCollector;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Stringable;

/**
 * Searches the public web via the Tavily API. Used by agents to discover
 * external lost/found pet posts that may match a reported pet.
 */
class WebPetSearchTool extends TavilySearchTool
{
    public const NAME = 'buscar_mascota_web';

    public function name(): string
    {
        return self::NAME;
    }

    public function description(): Stringable|string
    {
        return 'Busca en la web pública avisos de mascotas perdidas, encontradas o avistadas. '
            .'Devuelve una lista de resultados con título, url y contenido extraído. '
            .'Usá consultas cortas en español rioplatense.';
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()
                ->description('Consulta de búsqueda en español, por ejemplo: "perro caniche marrón perdido Palermo CABA".')
                ->required(),
        ];
    }

    /**
     * @param  array<int, array{title: string, url: string, content: string, score: float}>  $results
     * @param  array<int, mixed>  $images
     */
    protected function afterSearch(string $query, array $results, array $images): void
    {
        $this->collector()->add($query, $results, $images);
    }

    /**
     * The run-scoped sink that captures raw results and images for later review.
     * Resolved from the container since the agent instantiates this tool directly.
     */
    private function collector(): WebSearchHitCollector
    {
        return app(WebSearchHitCollector::class);
    }
}
