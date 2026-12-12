<?php

namespace App\Models;

use App\Utils\Enums\OutreachTargetStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One group inside an outreach plan, with the family's own tracking of whether
 * the case was already posted there. Removing a group soft deletes the row so a
 * later refresh does not put it back.
 *
 * @property OutreachTargetStatus $status
 */
class OutreachTarget extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'outreach_plan_id',
        'social_group_id',
        'status',
        'position',
        'published_at',
        'published_by',
        'added_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => OutreachTargetStatus::class,
            'position' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<OutreachPlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(OutreachPlan::class, 'outreach_plan_id');
    }

    /**
     * @return BelongsTo<SocialGroup, $this>
     */
    public function socialGroup(): BelongsTo
    {
        return $this->belongsTo(SocialGroup::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function isPublished(): bool
    {
        return $this->status === OutreachTargetStatus::PUBLISHED;
    }
}
