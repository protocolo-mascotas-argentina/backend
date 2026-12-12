<?php

namespace App\Models;

use App\Services\Velitas\Velitas;
use Database\Factories\PostVelitaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * One velita a family member lit for a lost or found post. Rows are never
 * edited after lighting, except to stamp that the case went dark; every rule
 * lives in {@see Velitas}.
 *
 * @property int $id
 * @property string $post_type
 * @property int $post_id
 * @property ?int $user_id
 * @property Carbon $lit_at
 * @property Carbon $burns_out_at
 * @property ?Carbon $dark_notified_at
 * @property-read LostPet|FoundPet|null $post
 * @property-read ?User $user
 */
class PostVelita extends Model
{
    /** @use HasFactory<PostVelitaFactory> */
    use HasFactory;

    protected $fillable = [
        'post_type',
        'post_id',
        'user_id',
        'lit_at',
        'burns_out_at',
        'dark_notified_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lit_at' => 'datetime',
            'burns_out_at' => 'datetime',
            'dark_notified_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function post(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<PostVelita>  $query
     */
    public function scopeLit(Builder $query): void
    {
        $query->where('burns_out_at', '>', now());
    }

    /**
     * @param  Builder<PostVelita>  $query
     */
    public function scopeForPost(Builder $query, LostPet|FoundPet $post): void
    {
        $query->where('post_type', $post->getMorphClass())->where('post_id', $post->getKey());
    }

    public function isLit(): bool
    {
        return $this->burns_out_at->isFuture();
    }

    /**
     * Share of the velita still standing, from 1 (just lit) to 0 (burnt out).
     */
    public function remainingFraction(): float
    {
        $total = $this->lit_at->diffInSeconds($this->burns_out_at);

        if ($total <= 0) {
            return 0.0;
        }

        $left = now()->diffInSeconds($this->burns_out_at, false);

        return max(0.0, min(1.0, $left / $total));
    }
}
