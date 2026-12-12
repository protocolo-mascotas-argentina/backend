<?php

namespace App\Enums;

/**
 * Where a found case a partner pushed to us stands. The values are the ones
 * MEIDAM-AR Intercambio 0.3.0 reports back on GET /cases/inbound/{id}.
 */
enum ExchangeInboundStatus: string
{
    /** Accepted and queued: photos are being fetched. */
    case Received = 'received';

    /** Waiting for a moderator before it goes live. */
    case Held = 'held';

    /** Live on our site as a found post. */
    case Published = 'published';

    /** A moderator turned it down; pushing it again doesn't reopen it. */
    case Rejected = 'rejected';

    /** Could not be processed, for instance no photo could be downloaded. */
    case Failed = 'failed';

    /** The partner took it back. Pushing it again starts over. */
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'En proceso',
            self::Held => 'Retenido',
            self::Published => 'Publicado',
            self::Rejected => 'Rechazado',
            self::Failed => 'Falló',
            self::Withdrawn => 'Retirado',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Received => 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-200',
            self::Held => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200',
            self::Published => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200',
            self::Rejected, self::Failed => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200',
            self::Withdrawn => 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-200',
        };
    }
}
