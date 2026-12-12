<?php

namespace App\Models;

use App\Enums\CaseReviewDecision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What one viewer did with one slide. Each person keeps their own progress,
 * so a family and every moderator can each say they went through it all.
 *
 * @property int $id
 * @property int $case_review_item_id
 * @property int $user_id
 * @property CaseReviewDecision $decision
 */
class CaseReviewMark extends Model
{
    protected $fillable = [
        'case_review_item_id',
        'user_id',
        'decision',
    ];

    protected function casts(): array
    {
        return [
            'decision' => CaseReviewDecision::class,
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(CaseReviewItem::class, 'case_review_item_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
