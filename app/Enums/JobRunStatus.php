<?php

namespace App\Enums;

enum JobRunStatus: string
{
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Released = 'released';
    case Failed = 'failed';
    case Interrupted = 'interrupted';

    public function label(): string
    {
        return match ($this) {
            self::Running => 'En curso',
            self::Succeeded => 'OK',
            self::Released => 'Reintento',
            self::Failed => 'Falló',
            self::Interrupted => 'Interrumpido',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Running => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
            self::Succeeded => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
            self::Released => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300',
            self::Failed => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
            self::Interrupted => 'bg-gray-200 text-gray-800 dark:bg-gray-700 dark:text-gray-200',
        };
    }
}
