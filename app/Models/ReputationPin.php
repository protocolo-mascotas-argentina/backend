<?php

namespace App\Models;

use App\Enums\ReputationLevel;
use Database\Factories\ReputationPinFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A level staff fixed by hand, overriding what the ledger says until it is
 * removed or expires. Setting and removing one is in the activity log.
 *
 * @property int $id
 * @property int $user_id
 * @property ReputationLevel $level
 * @property string $reason
 * @property int|null $pinned_by
 * @property Carbon|null $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read User|null $pinner
 */
class ReputationPin extends Model
{
    /** @use HasFactory<ReputationPinFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'level',
        'reason',
        'pinned_by',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'level' => ReputationLevel::class,
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pinner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pinned_by');
    }

    public function isActive(): bool
    {
        return $this->expires_at === null || $this->expires_at->isFuture();
    }
}
