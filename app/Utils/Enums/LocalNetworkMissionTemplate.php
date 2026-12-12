<?php

namespace App\Utils\Enums;

/**
 * Small, concrete asks generated for every case a network takes on. Copy is
 * written for a neighbor with five free minutes, never for a professional.
 */
enum LocalNetworkMissionTemplate: string
{
    case SharePoster = 'share_poster';
    case CheckVets = 'check_vets';
    case WatchArea = 'watch_area';
    case AskNeighbors = 'ask_neighbors';
    case CheckLostPosters = 'check_lost_posters';
    case Custom = 'custom';

    /**
     * @return array<int, self>
     */
    public static function forLostCase(): array
    {
        return [self::SharePoster, self::CheckVets, self::WatchArea];
    }

    /**
     * @return array<int, self>
     */
    public static function forFoundCase(): array
    {
        return [self::SharePoster, self::AskNeighbors, self::CheckLostPosters];
    }

    public function title(string $petName, string $area, bool $isLost): string
    {
        return match ($this) {
            self::SharePoster => $isLost
                ? "Compartí el aviso de {$petName}"
                : "Compartí el aviso: ¿alguien conoce a {$petName}?",
            self::CheckVets => "Preguntá en veterinarias de {$area}",
            self::WatchArea => "Prestá atención cuando pases por {$area}",
            self::AskNeighbors => "Preguntá en tu edificio y comercios de {$area}",
            self::CheckLostPosters => "Buscá carteles de mascotas perdidas en {$area}",
            self::Custom => $petName,
        };
    }

    public function body(bool $isLost): string
    {
        return match ($this) {
            self::SharePoster => $isLost
                ? 'Mandalo a tus grupos de WhatsApp del barrio y compartilo en redes. Mientras más vecinos lo vean, mejor.'
                : 'Mandalo a tus grupos del barrio. Quizás alguien reconoce a esta mascota y sabe quién es su familia.',
            self::CheckVets => 'Pasá o llamá a una veterinaria o pet shop cercano y mostrales la foto. Muchas mascotas terminan ahí.',
            self::WatchArea => 'Si salís a caminar o hacer mandados por la zona, mirá con atención. Si la ves, avisá desde el aviso.',
            self::AskNeighbors => 'Preguntale a tu encargado, a vecinos y a los comercios de la cuadra si reconocen a esta mascota.',
            self::CheckLostPosters => 'Si ves un cartel de alguien que busca una mascota parecida, avisá desde el aviso.',
            self::Custom => '',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::SharePoster => 'Difusión',
            self::CheckVets => 'Veterinarias',
            self::WatchArea => 'Atención en la zona',
            self::AskNeighbors => 'Vecinos',
            self::CheckLostPosters => 'Carteles',
            self::Custom => 'Personalizada',
        };
    }
}
