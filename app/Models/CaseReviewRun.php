<?php

namespace App\Models;

use App\Enums\CaseReviewRunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One pass of "Repaso caso por caso" over a lost case, frozen when built so a
 * replay shows exactly what was reviewed. The first run holds every post the
 * engine scanned; each later one only the posts that are new or changed since
 * (see CaseReviewBuilder).
 *
 * `stats` describes the whole scan of that pass, not just the items stored.
 *
 * @property int $id
 * @property int $lost_pet_id
 * @property int $number
 * @property CaseReviewRunStatus $status
 * @property int|null $requested_by_user_id
 * @property Carbon|null $window_from
 * @property Carbon|null $window_to
 * @property int|null $radius_km
 * @property int $scanned_count
 * @property int $items_count
 * @property int $photo_pairs_scored
 * @property array<string, mixed>|null $stats
 * @property string|null $error
 * @property Carbon|null $built_at
 * @property-read LostPet $lostPet
 */
class CaseReviewRun extends Model
{
    protected $fillable = [
        'lost_pet_id',
        'number',
        'status',
        'requested_by_user_id',
        'window_from',
        'window_to',
        'radius_km',
        'scanned_count',
        'items_count',
        'photo_pairs_scored',
        'stats',
        'error',
        'built_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => CaseReviewRunStatus::class,
            'window_from' => 'datetime',
            'window_to' => 'datetime',
            'stats' => 'array',
            'built_at' => 'datetime',
        ];
    }

    public function lostPet(): BelongsTo
    {
        return $this->belongsTo(LostPet::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CaseReviewItem::class)->orderBy('position');
    }

    public function isReady(): bool
    {
        return $this->status === CaseReviewRunStatus::Ready;
    }

    public function isBuilding(): bool
    {
        return $this->status === CaseReviewRunStatus::Building;
    }
}
