<?php

namespace App\Utils\Forms;

use App\Utils\Enums\Species;

class CredentialFormConfig
{
    /**
     * @return array<string, mixed>
     */
    public static function get(Species $species): array
    {
        return match ($species) {
            Species::DOG => [
                'species' => Species::DOG,
                'title' => 'IDM canino — Identificación de Mascota',
                'formCode' => 'CD',
                'formId' => 'credentialDogForm',
                'icon' => '/storage/site/icons/perro.png',
                'iconAlt' => 'IDM Canino',
                'headline' => 'IDM Canino',
                'contextLabel' => 'IDM de perro',
                'description' => 'Quiero el documento de identidad (extraoficial) de mi perro.',
                'petType' => 'perro',
                'petTypeArticle' => 'tu perro',
                'route' => 'credential-dogs.store',
                'createRoute' => 'credential-dogs.create',
                'animalConfigKey' => 'dogs',
                'opengraph' => '/storage/site/opengraph/idm.png',
            ],
            Species::CAT => [
                'species' => Species::CAT,
                'title' => 'IDM felino — Identificación de Mascota',
                'formCode' => 'CC',
                'formId' => 'credentialCatForm',
                'icon' => '/storage/site/icons/gato.png',
                'iconAlt' => 'IDM Felino',
                'headline' => 'IDM Felino',
                'contextLabel' => 'IDM de gato',
                'description' => 'Quiero el documento de identidad (extraoficial) de mi gato.',
                'petType' => 'gato',
                'petTypeArticle' => 'tu gato',
                'route' => 'credential-cats.store',
                'createRoute' => 'credential-cats.create',
                'animalConfigKey' => 'cats',
                'opengraph' => '/storage/site/opengraph/idm.png',
            ],
            default => throw new \InvalidArgumentException('Unsupported species for credential form'),
        };
    }
}
