<?php

namespace App\Utils\Enums;

enum ReadingStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'No iniciado',
            self::InProgress => 'En progreso',
            self::Completed => 'Completado',
        };
    }
}
