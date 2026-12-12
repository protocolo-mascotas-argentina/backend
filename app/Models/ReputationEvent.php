<?php

namespace App\Models;

use App\Enums\ReputationSignal;
use Database\Factories\ReputationEventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * One line of an account's reputation ledger. Rows are never deleted: a wrong
 * or outdated one is voided, so the trace of what moved a level stays. The
 * weight is only stored when staff chose it; otherwise the signal's current
 * weight from ReputationSettings applies.
 *
 * @property int $id
 * @property int $user_id
 * @property ReputationSignal $signal
 * @property int|null $weight
 * @property string|null $source_type
 * @property int|null $source_id
 * @property int|null $actor_id
 * @property string|null $reason
 * @property Carbon $occurred_at
 * @property Carbon|null $expires_at
 * @property bool $permanent
 * @property Carbon|null $voided_at
 * @property int|null $voided_by
 * @property string|null $void_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read User|null $actor
 * @property-read User|null $voider
 */
class ReputationEvent extends Model
{
    /** @use HasFactory<ReputationEventFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'signal',
        'weight',
        'source_type',
        'source_id',
        'actor_id',
        'reason',
        'occurred_at',
        'expires_at',
        'permanent',
        'voided_at',
        'voided_by',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'signal' => ReputationSignal::class,
            'weight' => 'integer',
            'occurred_at' => 'datetime',
            'expires_at' => 'datetime',
            'permanent' => 'boolean',
            'voided_at' => 'datetime',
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
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeNotVoided(Builder $query): Builder
    {
        return $query->whereNull('voided_at');
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    public function sourceKey(): string
    {
        return $this->signal->value.'|'.$this->source_type.'|'.$this->source_id;
    }
}
