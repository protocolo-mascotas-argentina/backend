<?php

namespace App\Services\Prayers;

use Illuminate\Support\Collection;

class PrayersListTextBuilder
{
    public function build(Collection $pets): string
    {
        $intro = $this->getIntroText();
        $body = $this->getBodyText($pets);
        $outro = $this->getOutroText();

        return trim("{$intro}\n\n{$body}\n\n{$outro}");
    }

    protected function getIntroText(): string
    {
        return <<<'TEXT'
    🙏 *Oración de los domingos*

    Esta semana seguimos acompañando a todas las familias que todavía buscan a sus compañeros de vida.

    Hoy hacemos una pausa para pedir a nuestro Señor Jesús esperanza, fortaleza y un pronto reencuentro para cada uno de ellos.

    ❤️ Que ninguna búsqueda pierda la esperanza.
    TEXT;
    }

    protected function getBodyText(Collection $pets): string
    {
        return $pets->map(function ($pet) {
            $genderEmoji = $pet->petable?->getGenderEmoji() ?? '';
            $speciesEmoji = $pet->petable?->getPetEmoji() ?? '';
            $province = $pet->location?->state ?? '';
            $days = intval($pet->lost_at?->diffInDays()) ?? '';
            $text = "{$speciesEmoji}{$genderEmoji} {$pet->pet_name} (MMN {$pet->petable->id})";
            if (! empty($days)) {
                $text .= ", {$days} días";
            }
            if (! empty($province)) {
                $text .= ", {$province}";
            }

            return $text;
        })->implode("\n");
    }

    protected function getOutroText(): string
    {
        return <<<'TEXT'
        Pendientes unos de otros, dispuestos a ayudar, compartir y sostener con palabras, acciones y oración. Un mensaje de aliento y un gesto solidario nos acercan más a la oportunidad de reencuentro. 💖
        📩 *Si tu mascota no fue mencionada y querés incluirla en la próxima lista de oraciones,* no olvides **renovar** la publicación y escribinos por WhatsApp para sumarla a la cadena solidaria de fe y esperanza. (GRATIS) 💌
        TEXT;
    }
}
