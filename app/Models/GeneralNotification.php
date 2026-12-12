<?php

namespace App\Models;

use App\Enums\NotificationType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property NotificationType $type
 * @property string $title
 * @property string|null $body
 * @property string|null $url
 * @property Carbon $published_at
 * @property Carbon|null $expires_at
 * @property int|null $created_by
 * @property-read Collection<int, GeneralNotificationRead> $reads
 * @property-read User|null $author
 *
 * A notification written once and shown to every user, instead of being
 * addressed to a single notifiable. Read state lives in a per-user pivot so a
 * community-wide announcement costs one row, not one row per account.
 */
class GeneralNotification extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'type',
        'title',
        'body',
        'url',
        'published_at',
        'expires_at',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => NotificationType::class,
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reads(): HasMany
    {
        return $this->hasMany(GeneralNotificationRead::class);
    }

    /**
     * Published, not yet expired, and not scheduled for the future.
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('published_at', '<=', now())
            ->where(function (Builder $query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    /**
     * Only announcements created after the account existed; older ones would
     * arrive as stale history for a brand new user.
     */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where('published_at', '>=', $user->created_at);
    }
}
