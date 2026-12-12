<?php

namespace App\Enums;

use App\Ai\Agents\LostOwnerSearchAgent;
use App\Ai\Agents\PetOriginSearchAgent;
use App\Ai\Agents\SeenPetSearchAgent;
use App\Ai\Agents\WebPetSearchAgent;
use App\Models\FoundPet;
use App\Models\LostPet;

/**
 * A specialized web-search objective for a pet post. Each post type maps to the
 * intents that make sense for it, and every intent drives its own agent,
 * schedule and review semantics.
 *
 * - {@see self::Origin}: for a lost pet, locate the family's own original posts.
 * - {@see self::SeenMatch}: for a lost pet, locate a similar pet reported as
 *   seen or in transit (not the family's own lost report).
 * - {@see self::LostMatch}: for a found pet, locate the matching lost-owner post
 *   so contact details and the pet's name can be recovered.
 */
enum WebSearchIntent: string
{
    case Origin = 'origin';
    case SeenMatch = 'seen_match';
    case LostMatch = 'lost_match';

    /**
     * Intents applicable to a given post model class. Seen posts are not
     * searched under the specialized design and intentionally map to none.
     *
     * @param  class-string  $postClass
     * @return array<int, self>
     */
    public static function forPostType(string $postClass): array
    {
        return match (class_basename($postClass)) {
            'LostPet' => [self::Origin, self::SeenMatch],
            'FoundPet' => [self::LostMatch],
            default => [],
        };
    }

    /**
     * The post model class this intent searches from.
     *
     * @return class-string
     */
    public function postType(): string
    {
        return match ($this) {
            self::Origin, self::SeenMatch => LostPet::class,
            self::LostMatch => FoundPet::class,
        };
    }

    /**
     * @return class-string<WebPetSearchAgent>
     */
    public function agentClass(): string
    {
        return match ($this) {
            self::Origin => PetOriginSearchAgent::class,
            self::SeenMatch => SeenPetSearchAgent::class,
            self::LostMatch => LostOwnerSearchAgent::class,
        };
    }

    /**
     * Whether a high-confidence result for this intent should alert admins.
     * Origin finds the family's own posts, so it carries no reunification signal.
     */
    public function alerts(): bool
    {
        return match ($this) {
            self::SeenMatch, self::LostMatch => true,
            self::Origin => false,
        };
    }

    /**
     * Whether this intent's agent extracts contact/name/reward details from the
     * matched post (useful when the match belongs to a different party).
     */
    public function extractsDetails(): bool
    {
        return match ($this) {
            self::SeenMatch, self::LostMatch => true,
            self::Origin => false,
        };
    }

    public function defaultFrequency(): WebSearchFrequency
    {
        return match ($this) {
            self::Origin => WebSearchFrequency::Daily,
            self::SeenMatch, self::LostMatch => WebSearchFrequency::SixHourly,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Origin => 'Publicaciones originales de la familia',
            self::SeenMatch => 'Avistajes de una mascota similar',
            self::LostMatch => 'Dueño que la busca (perdida)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Origin => 'Origen',
            self::SeenMatch => 'Avistaje similar',
            self::LostMatch => 'Dueño buscando',
        };
    }
}
