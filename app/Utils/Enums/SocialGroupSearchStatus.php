<?php

namespace App\Utils\Enums;

enum SocialGroupSearchStatus: string
{
    case QUEUED = 'Q';
    case RUNNING = 'R';
    case COMPLETED = 'C';
    case FAILED = 'F';

    public function label(): string
    {
        return match ($this) {
            self::QUEUED => 'En cola',
            self::RUNNING => 'Ejecutando',
            self::COMPLETED => 'Completada',
            self::FAILED => 'Fallida',
        };
    }

    /**
     * daisyUI badge modifier for the status chip.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::QUEUED => 'dui-badge-ghost',
            self::RUNNING => 'dui-badge-info',
            self::COMPLETED => 'dui-badge-success',
            self::FAILED => 'dui-badge-error',
        };
    }

    public function isFinished(): bool
    {
        return $this === self::COMPLETED || $this === self::FAILED;
    }
}
