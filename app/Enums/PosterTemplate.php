<?php

namespace App\Enums;

enum PosterTemplate: string
{
    case Lost = 'perdido';
    case Found = 'encontrado';
    case Seen = 'avistado';

    public function label(): string
    {
        return match ($this) {
            self::Lost => 'PERDIDO',
            self::Found => 'ENCONTRADO',
            self::Seen => 'AVISTADO',
        };
    }

    public function intent(): string
    {
        return match ($this) {
            self::Lost => 'Mi mascota se perdió y la estoy buscando.',
            self::Found => 'Encontré una mascota perdida y la estoy reteniendo para buscar a su familia.',
            self::Seen => 'Vi una mascota perdida en la calle y quiero ayudar a su posible familia aportando datos de su ubicación.',
        };
    }

    public function posterTitle(): string
    {
        return match ($this) {
            self::Lost => 'BUSCAMOS A',
            self::Found => 'EN TRÁNSITO',
            self::Seen => 'AVISTAJE SIN RETENER',
        };
    }

    public function posterBanner(): string
    {
        return match ($this) {
            self::Lost => 'SE BUSCA',
            self::Found => 'EN TRÁNSITO',
            self::Seen => 'FUE VISTO',
        };
    }

    public function posterSubtitle(): string
    {
        return match ($this) {
            self::Lost => 'AYUDAME A REGRESAR A CASA',
            self::Found => 'BUSCAMOS A SU FAMILIA',
            self::Seen => 'AYUDANOS A ENCONTRARLO',
        };
    }

    public function leftFieldLabel(): string
    {
        return match ($this) {
            self::Lost => 'FECHA Y ZONA',
            self::Found => 'FECHA Y ZONA',
            self::Seen => 'FECHA Y ZONA',
        };
    }

    /**
     * @return array<int, string>
     */
    public function descriptionHints(): array
    {
        return match ($this) {
            self::Lost => [
                'Edad estimada y porte (chico, mediano, grande).',
                '¿Tenía collar? ¿De qué color? ¿Con chapita identificatoria?',
                '¿Está castrado/a o esterilizado/a?',
                '¿Tiene rabo natural o cortado?',
                '¿Manchas distintivas ocultas (panza, patas, axilas)?',
                '¿Alguna herida, cicatriz o problema de salud (medicación, ciego, sordo)?',
                '¿Tiene chip? ¿Tatuaje en la oreja o panza?',
                'Comportamiento: ¿amigable, temeroso, asustadizo, responde al nombre?',
            ],
            self::Found => [
                '¿Tenía collar cuando lo encontraste? ¿Color? ¿Chapita con datos?',
                '¿Parece castrado/a o esterilizado/a?',
                '¿Lo llevaste a una veterinaria para verificar su salud?',
                'Edad estimada y porte (chico, mediano, grande).',
                '¿Tenía heridas, garrapatas, estaba flaco o desorientado?',
                '¿Manchas distintivas ocultas (panza, patas, axilas)?',
                'Comportamiento: ¿amigable, asustado, agresivo, sociable con otros perros?',
            ],
            self::Seen => [
                '¿Tenía collar cuando lo viste? ¿Color?',
                '¿Iba solo o con otra persona / mascota?',
                '¿Hacia qué dirección se dirigía?',
                '¿Hora aproximada del avistaje?',
                '¿Se dejó acercar o salió corriendo?',
                '¿Estaba herido, asustado o tranquilo?',
                'Edad estimada y porte (chico, mediano, grande).',
            ],
        };
    }

    public function requiresName(): bool
    {
        return $this === self::Lost;
    }

    /**
     * @return array{primary: string, accent: string, text: string}
     */
    public function palette(): array
    {
        return match ($this) {
            self::Lost => ['primary' => '#dc2626', 'accent' => '#fee2e2', 'text' => '#7f1d1d'],
            self::Found => ['primary' => '#16a34a', 'accent' => '#dcfce7', 'text' => '#14532d'],
            self::Seen => ['primary' => '#2563eb', 'accent' => '#dbeafe', 'text' => '#1e3a8a'],
        };
    }

    public function allowsReward(): bool
    {
        return $this === self::Lost;
    }

    public function dateLabel(): string
    {
        return match ($this) {
            self::Lost => 'Última vez visto',
            self::Found => 'Encontrado el',
            self::Seen => 'Avistado el',
        };
    }
}
