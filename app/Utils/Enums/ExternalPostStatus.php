<?php

namespace App\Utils\Enums;

use App\Models\ExternalPost;

/**
 * Lifecycle stage of an {@see ExternalPost} as it moves through the
 * decoupled import pipeline. Each stage is advanced by its own queued job so a
 * failed run can be retried from the exact point it stopped.
 */
enum ExternalPostStatus: string
{
    case Pending = 'pending';
    case Downloaded = 'downloaded';
    case Classified = 'classified';
    case Processed = 'processed';
    case Enriched = 'enriched';
    case Skipped = 'skipped';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Downloaded => 'Imágenes descargadas',
            self::Classified => 'Clasificado',
            self::Processed => 'Procesado',
            self::Enriched => 'Enriquecido',
            self::Skipped => 'Omitido',
            self::Failed => 'Fallido',
        };
    }

    /**
     * daisyUI badge tone used to colour this stage across admin panels.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Processed, self::Enriched => 'dui-badge-success',
            self::Downloaded, self::Classified => 'dui-badge-info',
            self::Pending, self::Skipped => 'dui-badge-ghost',
            self::Failed => 'dui-badge-error',
        };
    }
}
