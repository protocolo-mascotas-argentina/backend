<?php

namespace App\Services\Intake;

use App\Enums\UserIntent;
use App\Models\UserIntake;

/**
 * Turns an intake answer into what to offer next: one primary step, picked by
 * priority (a case to post first, then helping, then a business contact,
 * then the tour), and the rest as secondary links. Nothing is joined on the
 * person's behalf.
 *
 * @phpstan-type Action array{label: string, url: string}
 * @phpstan-type Step array{key: string, title: string, description: string, actions: list<Action>}
 */
class IntakeNextStep
{
    /**
     * @return array{primary: Step, secondary: list<Step>}
     */
    public function for(UserIntake $intake): array
    {
        $steps = [];

        if ($intake->hasIntent(UserIntent::LostPet)) {
            $steps[] = $this->step('lost', 'Publicá a tu mascota perdida', 'Es gratis. Cuanto antes la publiques, antes la cruzamos con las encontradas y avistadas.', [
                ['label' => 'Es un perro', 'url' => route('lost-dogs.create')],
                ['label' => 'Es un gato', 'url' => route('lost-cats.create')],
            ]);
        }

        if ($intake->hasIntent(UserIntent::FoundPet)) {
            $steps[] = $this->step('found', 'Publicá a la mascota que encontraste', 'Así su familia la puede encontrar y te avisamos si aparece un caso parecido.', [
                ['label' => 'Es un perro', 'url' => route('found-dogs.create')],
                ['label' => 'Es un gato', 'url' => route('found-cats.create')],
            ]);
        }

        if ($intake->hasIntent(UserIntent::SeenPet)) {
            $steps[] = $this->step('seen', 'Contanos dónde la viste', 'Un avistaje toma un minuto y puede ser la pista que una familia necesita.', [
                ['label' => 'Cargar avistaje', 'url' => route('quick-sighting.create')],
            ]);
        }

        if ($intake->hasIntent(UserIntent::Help) || $intake->hasIntent(UserIntent::Spread)) {
            $steps[] = $this->step('help', 'Sumate a ayudar', 'Anotate en las caminatas solidarias de tu zona o elegí qué boletines querés recibir.', [
                ['label' => 'Caminatas solidarias', 'url' => route('search-walks.index')],
                ['label' => 'Elegir boletines', 'url' => route('user.profile.edit')],
            ]);
        }

        if ($intake->identity?->isBusiness()) {
            $steps[] = $this->step('business', 'Te vamos a contactar', 'El equipo va a revisar tus datos y te va a escribir para contarte cómo puede sumarse tu espacio.', [
                ['label' => 'Cómo funciona Misión Mascota', 'url' => route('how-it-works')],
            ]);
        }

        $steps[] = $this->step('tour', 'Conocé cómo funciona', 'Mirá cómo cruzamos perdidos, encontrados y avistados para reunir familias.', [
            ['label' => 'Cómo funciona', 'url' => route('how-it-works')],
        ]);

        $primary = array_shift($steps);

        return [
            'primary' => $primary,
            'secondary' => $steps,
        ];
    }

    /**
     * @param  list<Action>  $actions
     * @return Step
     */
    private function step(string $key, string $title, string $description, array $actions): array
    {
        return ['key' => $key, 'title' => $title, 'description' => $description, 'actions' => $actions];
    }
}
