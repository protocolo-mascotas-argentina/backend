<?php

namespace App\Enums;

enum DashboardPersona: string
{
    case Newcomer = 'newcomer';
    case Root = 'root';
    case Moderator = 'moderator';
    case Family = 'family';
    case Transit = 'transit';

    public function label(): string
    {
        return match ($this) {
            self::Newcomer => 'Bienvenida',
            self::Root => 'Sistema',
            self::Moderator => 'Moderación',
            self::Family => 'Mi búsqueda',
            self::Transit => 'Mascota en tránsito',
        };
    }

    public function tagline(): string
    {
        return match ($this) {
            self::Newcomer => 'Empezá por acá: publicá tu reporte.',
            self::Root => 'Estado de la plataforma, colas de trabajo y salud del sistema.',
            self::Moderator => 'Cola de moderación, publicaciones y comunidad.',
            self::Family => 'Seguimiento de tu mascota perdida y coincidencias.',
            self::Transit => 'Gestión de la mascota que encontraste y su familia.',
        };
    }

    /**
     * Blade partial that renders the persona body.
     */
    public function view(): string
    {
        return 'dashboard.personas.'.$this->value;
    }

    /**
     * daisyUI accent used for the persona badge and highlights.
     */
    public function accent(): string
    {
        return match ($this) {
            self::Newcomer => 'dui-badge-accent',
            self::Root => 'dui-badge-error',
            self::Moderator => 'dui-badge-secondary',
            self::Family => 'dui-badge-primary',
            self::Transit => 'dui-badge-info',
        };
    }
}
