<?php

namespace App\Utils\Forms;

use App\Utils\Enums\Species;

class FoundPetFormConfig
{
    public static function get(Species $species): array
    {
        return match ($species) {
            Species::DOG => [
                'species' => Species::DOG,
                'formId' => 'foundDogForm',
                'headline' => 'Reportar Perro Encontrado',
                'description' => '¡Gracias por ayudar a un perrito perdido! Completá este sencillo formulario para reportar a la mascota que encontraste y que estás resguardando en cualquier parte de Argentina. Nuestro objetivo es ayudarte a reunirlo con su familia lo antes posible.',
                'icon' => '/storage/site/icons/perro.png',
                'iconAlt' => 'Reportar Perro Encontrado',
                'petTypeLabel' => 'perro',
                'petDataHeading' => 'Datos del perro encontrado',
                'route' => 'found-dogs.store',
                'eventIdPrefix' => 'FD',
                'formType' => 'FOUND_DOG',
                'formVersion' => 'found-dog-v1',
                'activityLogMessage' => 'cargó un formulario de canino encontrado',
                'contextLabel' => 'Perro encontrado y retenido',
                'colorClass' => 'text-emerald-600',
                'seoTitle' => '🐶🟢📋 Formulario Canino Encontrado',
                'seoImage' => '/storage/site/opengraph/formulario-ce.png',
            ],
            Species::CAT => [
                'species' => Species::CAT,
                'formId' => 'foundCatForm',
                'headline' => 'Gato Encontrado',
                'description' => '¡Gracias por ayudar a un gato perdido! Completá este sencillo formulario para reportar a la mascota que encontraste y que estás resguardando en cualquier parte de Argentina. Nuestro objetivo es ayudarte a reunirlo con su familia lo antes posible.',
                'icon' => '/storage/site/icons/gato.png',
                'iconAlt' => 'Reportar Gato Encontrado',
                'petTypeLabel' => 'gato',
                'petDataHeading' => 'Datos del gato encontrado',
                'route' => 'found-cats.store',
                'eventIdPrefix' => 'FC',
                'formType' => 'FOUND_CAT',
                'formVersion' => 'found-cat-v1',
                'activityLogMessage' => 'cargó un formulario de felino encontrado',
                'contextLabel' => 'Gato encontrado y retenido',
                'colorClass' => 'text-emerald-600',
                'seoTitle' => '🐱🟢📋 Formulario Felino Encontrado',
                'seoImage' => '/storage/site/opengraph/formulario-fe.png',
            ],
            default => throw new \InvalidArgumentException('Invalid species for found pet form'),
        };
    }
}
