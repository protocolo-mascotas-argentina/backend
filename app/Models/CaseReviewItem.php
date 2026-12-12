<?php

namespace App\Models;

use App\Enums\CaseReviewReason;
use App\Enums\CaseReviewTier;
use App\Enums\PetPostKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One scanned found or seen post inside a review run, with every reason the
 * engine had to rule it out, as raw values so the page can word them.
 *
 * @property int $id
 * @property int $case_review_run_id
 * @property PetPostKind $kind
 * @property int $counterpart_id
 * @property int $position
 * @property CaseReviewTier $tier
 * @property array<int, array<string, mixed>> $reasons
 * @property bool $needs_decision
 * @property bool $urgent
 * @property bool $has_photo
 * @property float|null $photo_score
 * @property int|null $trait_match
 * @property int|null $comparison_id
 * @property int|null $best_lost_media_id
 * @property int|null $best_counterpart_media_id
 * @property int|null $distance_km
 * @property Carbon|null $occurred_at
 * @property Carbon|null $counterpart_updated_at
 * @property array<string, mixed>|null $details
 * @property-read CaseReviewRun $run
 */
class CaseReviewItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'case_review_run_id',
        'kind',
        'counterpart_id',
        'position',
        'tier',
        'reasons',
        'needs_decision',
        'urgent',
        'has_photo',
        'photo_score',
        'trait_match',
        'comparison_id',
        'best_lost_media_id',
        'best_counterpart_media_id',
        'distance_km',
        'occurred_at',
        'counterpart_updated_at',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'kind' => PetPostKind::class,
            'tier' => CaseReviewTier::class,
            'reasons' => 'array',
            'needs_decision' => 'boolean',
            'urgent' => 'boolean',
            'has_photo' => 'boolean',
            'photo_score' => 'float',
            'occurred_at' => 'datetime',
            'counterpart_updated_at' => 'datetime',
            'details' => 'array',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(CaseReviewRun::class, 'case_review_run_id');
    }

    public function marks(): HasMany
    {
        return $this->hasMany(CaseReviewMark::class);
    }

    public function ref(): string
    {
        return $this->kind->value.':'.$this->counterpart_id;
    }

    /**
     * @return array<int, CaseReviewReason>
     */
    public function reasonCodes(): array
    {
        return array_values(array_filter(array_map(
            fn (array $reason): ?CaseReviewReason => CaseReviewReason::tryFrom((string) ($reason['code'] ?? '')),
            $this->reasons ?? [],
        )));
    }
}
