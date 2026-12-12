<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Señas particulares: distinctive features the AI reads from a case's public
 * photos and description, seen and searched only by the team.
 */
class PetFeatureSettings extends Settings
{
    /**
     * Off at deploy; staff switch it on after checking a first small batch.
     */
    public bool $enabled;

    /**
     * Features below this 1-10 confidence are dropped, not saved.
     */
    public int $minConfidence;

    /**
     * Most features kept from one extraction.
     */
    public int $maxFeatures;

    /**
     * Most public pet photos sent to the model per extraction.
     */
    public int $maxPhotos;

    /**
     * Most candidate pets one search compares against.
     */
    public int $candidateCap;

    public static function group(): string
    {
        return 'pet_features';
    }
}
