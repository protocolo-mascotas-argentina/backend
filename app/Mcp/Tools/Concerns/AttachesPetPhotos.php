<?php

namespace App\Mcp\Tools\Concerns;

use App\Models\Pet;
use App\Services\PublicApi\PublicPetQueryService;
use Laravel\Mcp\Response;

/**
 * Sends the pet photos themselves as MCP image content, each after a label
 * naming the post, so a client that renders tool images shows ours instead
 * of finding a picture by name (which has shown another animal).
 */
trait AttachesPetPhotos
{
    private const int PHOTOS_PER_RESPONSE = 3;

    /**
     * @param  list<array<string, mixed>>  $pets  public pet shapes, best first
     * @return list<Response>
     */
    private function petPhotos(array $pets): array
    {
        $service = app(PublicPetQueryService::class);
        $parts = [];

        foreach (array_slice($pets, 0, self::PHOTOS_PER_RESPONSE) as $position => $shape) {
            $pet = Pet::find($shape['id'] ?? null);
            $post = $pet === null ? null : $service->findByPet($pet);
            $bytes = $post === null ? null : $service->thumbnailBytes($post);

            if ($bytes === null) {
                continue;
            }

            $name = $shape['pet_name'] ?: 'sin nombre';
            $parts[] = Response::text('Photo of result '.($position + 1).": {$name} (id {$shape['id']}), {$shape['url']}. ".PublicPetQueryService::PHOTO_USAGE);
            $parts[] = Response::image($bytes, 'image/jpeg');
        }

        return $parts;
    }
}
