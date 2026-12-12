<?php

namespace App\Services\MatchingShowcase;

/**
 * The words under each beat of the showcase animation. Built with the
 * snapshot so the page only prints them.
 */
class ShowcaseCaptions
{
    /**
     * The "look" beat discards nothing: it shows how many same-species posts
     * look alike anywhere before the other filters, and is left out when the
     * lost pet has no photo vector to compare (`$lookAlikes` null).
     *
     * @param  array<string, int>  $counts  survivors after each stage, universe first
     * @return array<int, array{key: string, label: string, survivors: int, discarded: int, caption: string}>
     */
    public static function stages(array $counts, string $name, bool $female, int $radiusKm, int $moreSurvivors, ?int $lookAlikes = null): array
    {
        $lost = $female ? 'perdida' : 'perdido';
        $format = fn (int $number): string => number_format($number, 0, ',', '.');

        $captions = [
            'universe' => [
                'label' => 'Todos los casos',
                'caption' => "Mientras {$name} estaba {$lost}, se publicaron {$format($counts['universe'])} mascotas encontradas o vistas en todo el país.",
            ],
            'species' => [
                'label' => 'Especie',
                'caption' => 'Descartamos :discarded de otra especie.',
            ],
            'look' => [
                'label' => 'Parecido',
                'caption' => match (true) {
                    $lookAlikes === 0 => "Si solo miráramos las fotos, ninguna se parece mucho a {$name} todavía.",
                    $lookAlikes === 1 => "Si solo miráramos las fotos, una se parece a {$name}, en cualquier parte del país. Ahora veamos si puede ser.",
                    default => "Si solo miráramos las fotos, {$format((int) $lookAlikes)} se parecen a {$name}, en cualquier parte del país. Ahora veamos cuáles pueden ser.",
                },
            ],
            'sex' => [
                'label' => 'Sexo',
                'caption' => 'Descartamos :discarded de otro sexo.',
            ],
            'dates' => [
                'label' => 'Fechas',
                'caption' => "Descartamos :discarded que aparecieron antes de que {$name} se perdiera.",
            ],
            'radius' => [
                'label' => 'Zona',
                'caption' => "Nos quedamos con la zona de búsqueda, unos {$format($radiusKm)} km alrededor de donde se perdió: descartamos :discarded.",
            ],
            'traits' => [
                'label' => 'Rasgos',
                'caption' => $counts['traits'] === 0 && $counts['radius'] > 0
                    ? 'El motor comparó tamaño, pelaje, colores y edad: ninguna se parecía lo suficiente.'
                    : 'El motor comparó tamaño, pelaje, colores y edad: :discarded no se parecían lo suficiente.',
            ],
            'photo' => [
                'label' => 'Fotos',
                'caption' => match (true) {
                    $counts['photo'] === 0 => 'Todavía no apareció ninguna foto parecida.',
                    $counts['photo'] === 1 => 'Comparamos las fotos una por una: quedó una muy parecida.',
                    $moreSurvivors > 0 => "Comparamos las fotos una por una: quedaron :survivors muy parecidas. Acá están las más cercanas; {$format($moreSurvivors)} más también se parecen.",
                    default => 'Comparamos las fotos una por una: quedaron :survivors muy parecidas.',
                },
            ],
        ];

        if ($lookAlikes === null) {
            unset($captions['look']);
        }

        $stages = [];
        $previous = $counts['universe'];

        foreach ($captions as $key => $copy) {
            $survivors = $key === 'look' ? $counts['species'] : $counts[$key];
            $discarded = in_array($key, ['universe', 'look'], true) ? 0 : $previous - $survivors;

            $stages[] = [
                'key' => $key,
                'label' => $copy['label'],
                'survivors' => $survivors,
                'discarded' => $discarded,
                'caption' => strtr($copy['caption'], [':discarded' => $format($discarded), ':survivors' => $format($survivors)]),
            ];

            $previous = $survivors;
        }

        return $stages;
    }

    /**
     * The timeline's two extra beats: the moment the lost post went up, and
     * the tally once the playhead reaches the end. They tell apart the posts
     * the case was crossed with on publication from the ones crossed as they
     * arrived.
     *
     * @return array{published: string, summary: string}
     */
    public static function arrivals(int $before, int $after, string $name, bool $female): array
    {
        $format = fn (int $number): string => number_format($number, 0, ',', '.');
        $published = $female ? 'publicada' : 'publicado';

        return [
            'published' => match (true) {
                $before === 0 => "Acá se publicó {$name}. Todavía no había nada para cruzar: desde ahora, cada caso nuevo se compara apenas llega.",
                $before === 1 => "Acá se publicó {$name}: el motor lo cruzó enseguida con la única publicación que ya estaba. Desde ahora, cada caso nuevo se compara apenas llega.",
                default => "Acá se publicó {$name}: el motor lo cruzó enseguida con {$format($before)} publicaciones que ya estaban. Desde ahora, cada caso nuevo se compara apenas llega.",
            },
            'summary' => match (true) {
                $after === 0 && $before === 1 => "En total, una publicación ya estaba cuando se publicó {$name}. Todavía no llegó ninguna nueva.",
                $after === 0 => "En total, {$format($before)} publicaciones ya estaban cuando se publicó {$name}. Todavía no llegó ninguna nueva.",
                $before === 0 && $after === 1 => "La única publicación llegó después de que {$name} quedara {$published}, y se comparó apenas apareció.",
                $before === 0 => "Las {$format($after)} llegaron después de que {$name} quedara {$published}, y cada una se comparó apenas apareció.",
                $after === 1 && $before === 1 => "En total: una publicación ya estaba cuando se publicó {$name}, y una llegó después y se comparó apenas apareció.",
                $after === 1 => "En total: {$format($before)} publicaciones ya estaban cuando se publicó {$name}, y una llegó después y se comparó apenas apareció.",
                $before === 1 => "En total: una publicación ya estaba cuando se publicó {$name}, y {$format($after)} llegaron después y se compararon apenas aparecieron.",
                default => "En total: {$format($before)} publicaciones ya estaban cuando se publicó {$name}, y {$format($after)} llegaron después y se compararon apenas aparecieron.",
            },
        ];
    }
}
