<?php

namespace App\Enums;

/**
 * One-tap reactions on the reunions wall. Counts are public; who reacted never is.
 */
enum ReunionReactionKind: string
{
    case Heart = 'heart';
    case Party = 'party';
    case Paw = 'paw';

    public function emoji(): string
    {
        return match ($this) {
            self::Heart => '❤️',
            self::Party => '🎉',
            self::Paw => '🐾',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Heart => 'Me emociona',
            self::Party => 'A festejar',
            self::Paw => 'Huellita de apoyo',
        };
    }
}
