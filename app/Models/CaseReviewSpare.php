<?php

namespace App\Models;

use App\Enums\CaseReviewSpareStatus;
use App\Enums\PetPostKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A pair someone set aside from their review for a deeper look. It names the
 * pair itself, not just the slide, so it outlives the run it came from when
 * old runs are purged. A family's spares reach moderation; a moderator may
 * promote one into a real comparison or sighting.
 *
 * @property int $id
 * @property int $lost_pet_id
 * @property PetPostKind $kind
 * @property int $counterpart_id
 * @property int|null $case_review_item_id
 * @property int $user_id
 * @property bool $by_staff
 * @property bool $urgent
 * @property CaseReviewSpareStatus $status
 * @property int|null $handled_by_user_id
 * @property Carbon|null $handled_at
 * @property Carbon|null $created_at
 * @property-read LostPet $lostPet
 * @property-read CaseReviewItem|null $item
 * @property-read User $user
 */
class CaseReviewSpare extends Model
{
    protected $fillable = [
        'lost_pet_id',
        'kind',
        'counterpart_id',
        'case_review_item_id',
        'user_id',
        'by_staff',
        'urgent',
        'status',
        'handled_by_user_id',
        'handled_at',
    ];

    protected function casts(): array
    {
        return [
            'kind' => PetPostKind::class,
            'by_staff' => 'boolean',
            'urgent' => 'boolean',
            'status' => CaseReviewSpareStatus::class,
            'handled_at' => 'datetime',
        ];
    }

    public function lostPet(): BelongsTo
    {
        return $this->belongsTo(LostPet::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(CaseReviewItem::class, 'case_review_item_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by_user_id');
    }

    public function counterpart(): FoundPet|SeenPet|null
    {
        /** @var class-string<FoundPet|SeenPet> $class */
        $class = $this->kind->modelClass();

        return $class::query()->find($this->counterpart_id);
    }

    public function isOpen(): bool
    {
        return $this->status === CaseReviewSpareStatus::Open;
    }
}
