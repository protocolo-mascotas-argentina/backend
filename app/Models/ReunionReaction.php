<?php

namespace App\Models;

use App\Enums\ReunionReactionKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $reactable_type
 * @property int $reactable_id
 * @property ReunionReactionKind $kind
 */
class ReunionReaction extends Model
{
    protected $fillable = [
        'user_id',
        'reactable_type',
        'reactable_id',
        'kind',
    ];

    protected function casts(): array
    {
        return [
            'kind' => ReunionReactionKind::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The card the reaction was left on: a ReunitedPet, or a LostPet / FoundPet
     * marked as reunited without one.
     */
    public function reactable(): MorphTo
    {
        return $this->morphTo();
    }
}
