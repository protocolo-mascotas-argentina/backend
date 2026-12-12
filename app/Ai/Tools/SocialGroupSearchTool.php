<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Stringable;

/**
 * Searches the public web via the Tavily API for community groups (Facebook,
 * WhatsApp, Telegram, Instagram) dedicated to lost and found pets.
 */
class SocialGroupSearchTool extends TavilySearchTool
{
    public const NAME = 'buscar_grupos_web';

    public function name(): string
    {
        return self::NAME;
    }

    public function description(): Stringable|string
    {
        return 'Busca en la web pública grupos y comunidades de mascotas perdidas y encontradas '
            .'(Facebook, WhatsApp, Telegram, Instagram). Devuelve título, url y contenido extraído. '
            .'Usá consultas cortas en español rioplatense.';
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()
                ->description('Consulta de búsqueda en español, por ejemplo: "grupo facebook mascotas perdidas Rosario Santa Fe".')
                ->required(),
        ];
    }

    protected function includesImages(): bool
    {
        return false;
    }

    protected function maxResults(): int
    {
        return (int) config('biz.social_groups.max_results', 10);
    }
}
