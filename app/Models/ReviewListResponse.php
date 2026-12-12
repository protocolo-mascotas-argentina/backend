<?php

namespace App\Models;

use App\Enums\ReviewListDecision;
use App\Utils\Enums\MatchCaseDecisionReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * What one recipient did with one pair: the answer they gave, and when they
 * first opened the other side's contact details.
 *
 * @property int $id
 * @property int $review_list_entry_id
 * @property int $review_list_recipient_id
 * @property ?ReviewListDecision $decision
 * @property ?MatchCaseDecisionReason $reason
 * @property ?string $note
 * @property ?Carbon $decided_at
 * @property ?Carbon $contacts_seen_at
 */
class ReviewListResponse extends Model
{
    protected $fillable = [
        'review_list_entry_id',
        'review_list_recipient_id',
        'decision',
        'reason',
        'note',
        'decided_at',
        'contacts_seen_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'decision' => ReviewListDecision::class,
            'reason' => MatchCaseDecisionReason::class,
            'decided_at' => 'datetime',
            'contacts_seen_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ReviewListEntry, $this>
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(ReviewListEntry::class, 'review_list_entry_id');
    }

    /**
     * @return BelongsTo<ReviewListRecipient, $this>
     */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(ReviewListRecipient::class, 'review_list_recipient_id');
    }
}
