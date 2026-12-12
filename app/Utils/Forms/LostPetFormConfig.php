<?php

namespace App\Utils\Forms;

use App\Utils\Enums\Species;

class LostPetFormConfig
{
    public static function get(Species $species): array
    {
        return match ($species) {
            Species::DOG => [
                'species' => Species::DOG,
                'title' => 'Publicar un canino extraviado/buscado',
                'formCode' => 'CP',
                'formId' => 'lostDogForm',
                'icon' => '/storage/site/icons/perro.png',
                'iconAlt' => 'Publicar Perro Perdido',
                'headline' => 'Canino Perdido',
                'contextLabel' => 'Perro perdido',
                'description' => 'Quiero iniciar una búsqueda para mi perro extraviado.',
                'petType' => 'perro',
                'petTypeArticle' => 'tu perro',
                'route' => 'lost-dogs.store',
            ],
            Species::CAT => [
                'species' => Species::CAT,
                'title' => 'Publicar un felino extraviado/buscado',
                'formCode' => 'FP',
                'formId' => 'lostCatForm',
                'icon' => '/storage/site/icons/gato.png',
                'iconAlt' => 'Publicar Gato Perdido',
                'headline' => 'Felino Perdido',
                'contextLabel' => 'Gato perdido',
                'description' => 'Quiero iniciar una búsqueda para mi gato extraviado',
                'petType' => 'gato',
                'petTypeArticle' => 'tu gato',
                'route' => 'lost-cats.store',
            ],
            default => throw new \InvalidArgumentException('Unsupported species for lost pet form'),
        };
    }
}
