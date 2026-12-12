<?php

namespace App\Models;

use App\Events\CancelVoted;
use App\Events\Voted;
use App\Utils\Votes\VoteItems;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;

/**
 * @property string $vote_type
 * @property string $votable_type
 * @property int $votable_id
 * @property int $user_id
 */
class Vote extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $dispatchesEvents = [
        'created' => Voted::class,
        'updated' => Voted::class,

        'deleted' => CancelVoted::class,
    ];

    public function __construct(array $attributes = [])
    {
        $this->table = \config('vote.votes_table');

        parent::__construct($attributes);
    }

    protected static function boot()
    {
        parent::boot();

        self::creating(function (Vote $vote) {
            $userForeignKey = \config('vote.user_foreign_key');
            $vote->{$userForeignKey} = $vote->{$userForeignKey} ?: Auth::id();
        });
    }

    public function votable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(\config('auth.providers.users.model'), \config('vote.user_foreign_key'));
    }

    /**
     * @return BelongsTo
     */
    public function voter()
    {
        return $this->user();
    }

    /**
     * @return Builder
     */
    public function scopeWithVotableType(Builder $query, string $type)
    {
        return $query->where('votable_type', \app($type)->getMorphClass());
    }

    /**
     * @return Builder
     */
    public function scopeWithVoteType(Builder $query, string $type)
    {
        return $query->where('vote_type', (string) new VoteItems($type));
    }

    public function isUp(): bool
    {
        return $this->vote_type === VoteItems::UP;
    }

    public function isDown(): bool
    {
        return $this->vote_type === VoteItems::DOWN;
    }
}
