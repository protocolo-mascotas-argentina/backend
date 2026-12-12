<?php

namespace App\Utils\Enums;

/**
 * What the person behind a post answered when we asked whether the case is
 * still alive. `StillOpen` is the "nothing changed" answer; the rest close the
 * case and map onto a {@see PostStatus}.
 */
enum PostCheckinAnswer: string
{
    case StillOpen = 'still_open';
    case Reunited = 'reunited';
    case Adopted = 'adopted';
    case Deceased = 'deceased';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::StillOpen => 'El caso sigue abierto',
            self::Reunited => 'Volvió con su familia',
            self::Adopted => 'Quedó en adopción',
            self::Deceased => 'Falleció',
            self::Closed => 'Se cerró el caso',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::StillOpen => 'dui-badge-success',
            self::Reunited => 'dui-badge-info',
            self::Adopted => 'dui-badge-info',
            self::Deceased => 'dui-badge-error',
            self::Closed => 'dui-badge-ghost',
        };
    }

    /**
     * Status the post moves to when this answer is recorded, or null when the
     * answer leaves the post where it is.
     */
    public function resultingStatus(): ?PostStatus
    {
        return match ($this) {
            self::StillOpen => null,
            self::Reunited => PostStatus::REUNITED,
            self::Adopted => PostStatus::ADOPTED,
            self::Deceased => PostStatus::DECEASED,
            self::Closed => PostStatus::DESISTED,
        };
    }

    /**
     * Whether the answer means we still have an open case to work on.
     */
    public function keepsCaseOpen(): bool
    {
        return $this === self::StillOpen;
    }
}
