<?php

namespace App\Services\Widgets;

use App\Enums\PetPostKind;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Pets that went missing on the nights people set off fireworks: Christmas Eve
 * and Day, New Year's Eve and New Year's Day. The widget exists to make that
 * yearly spike visible while it is happening.
 */
class FestivePetWidgetSpec extends PetWidgetSpec
{
    /** @var array<int, int> */
    private const DECEMBER_DAYS = [24, 25, 31];

    public function __construct(int $radiusKm = 25)
    {
        parent::__construct(PetPostKind::Lost, PostStatus::ACTIVE, $radiusKm, 'Festive Lost Pets');
    }

    public function constrain(Builder $query): void
    {
        $column = $this->kind->dateColumn();

        $query->where(function (Builder $dates) use ($column): void {
            $dates->where(function (Builder $december) use ($column): void {
                $december->where(DB::raw("MONTH({$column})"), 12)
                    ->whereIn(DB::raw("DAY({$column})"), self::DECEMBER_DAYS);
            })->orWhere(function (Builder $newYear) use ($column): void {
                $newYear->where(DB::raw("MONTH({$column})"), 1)
                    ->where(DB::raw("DAY({$column})"), 1);
            });
        });
    }
}
