<?php

namespace App\Services\Widgets;

use App\Enums\PetPostKind;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * What separates one embeddable pet widget from another: which post kind it
 * shows, in what state, how far around the viewer it looks, and how it is
 * labelled in the log.
 *
 * Everything else — the geofence, the row shape, the distance sort and the JSON
 * envelope — is the same for all of them and lives in {@see PetWidgetFeed}.
 * Subclass only to narrow the query further; see {@see FestivePetWidgetSpec}.
 */
class PetWidgetSpec
{
    /**
     * Posts older than this are not worth showing on a widget.
     */
    public const RECENT_DAYS = 90;

    public const LIMIT = 25;

    public function __construct(
        public readonly PetPostKind $kind,
        public readonly PostStatus $status,
        public readonly int $radiusKm,
        public readonly string $label,
    ) {}

    /**
     * Reunions are interesting in the order they happened, not in the order the
     * pets went missing.
     */
    public function orderColumn(): string
    {
        return $this->status === PostStatus::REUNITED
            ? 'reunited_at'
            : $this->kind->dateColumn();
    }

    /**
     * Hook for a widget that shows a subset of its kind. Does nothing by default.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     */
    public function constrain(Builder $query): void {}
}
