<?php

namespace App\Enums;

enum InstagramPostStatus: string
{
    /**
     * Waiting in the posting queue for its time.
     */
    case Scheduled = 'scheduled';

    case Pending = 'pending';
    case Published = 'published';
    case Failed = 'failed';

    /**
     * Staff looked at the suggestion and chose not to post it.
     */
    case Dismissed = 'dismissed';

    /**
     * Its time came but the case could no longer go out (closed, opted out,
     * no photos): the reason is on the row's error.
     */
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Programado',
            self::Pending => 'En cola',
            self::Published => 'Publicado',
            self::Failed => 'Falló',
            self::Dismissed => 'Descartado',
            self::Skipped => 'Salteado',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Scheduled => 'dui-badge-info',
            self::Pending => 'dui-badge-warning',
            self::Published => 'dui-badge-success',
            self::Failed => 'dui-badge-error',
            self::Dismissed => 'dui-badge-ghost',
            self::Skipped => 'dui-badge-ghost',
        };
    }
}
