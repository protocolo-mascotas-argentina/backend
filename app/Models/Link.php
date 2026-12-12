<?php

namespace App\Models;

use App\Utils\Enums\LinkPlatform;
use App\Utils\Enums\LinkSource;
use App\Utils\Enums\LinkStatus;
use App\Utils\Enums\LinkVisibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * An external publication of a case — the same lost pet posted on Facebook, on
 * Instagram, in a neighbourhood group. Only links whose host we trust (or that a
 * moderator approved) reach a visitor, and always through the outbound gateway.
 *
 * @property string $name
 * @property string $url
 * @property ?LinkPlatform $platform
 * @property LinkStatus $status
 * @property LinkVisibility $visibility
 * @property ?LinkSource $source
 * @property int $clicks
 * @property ?Carbon $last_clicked_at
 * @property ?Carbon $reviewed_at
 */
class Link extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'url',
        'platform',
        'linkable_id',
        'linkable_type',
        'visibility',
        'status',
        'source',
        'created_by_user_id',
        'reviewed_by_user_id',
        'reviewed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'platform' => LinkPlatform::class,
            'status' => LinkStatus::class,
            'visibility' => LinkVisibility::class,
            'source' => LinkSource::class,
            'reviewed_at' => 'datetime',
            'last_clicked_at' => 'datetime',
            'clicks' => 'integer',
        ];
    }

    public function linkable(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', LinkStatus::SAFE->value)
            ->where('visibility', LinkVisibility::VISIBILITY_PUBLIC->value);
    }

    public function scopePendingReview(Builder $query): Builder
    {
        return $query->where('status', LinkStatus::UNVERIFIED->value);
    }

    public function isPublic(): bool
    {
        return $this->visibility === LinkVisibility::VISIBILITY_PUBLIC;
    }

    public function isPrivate(): bool
    {
        return $this->visibility === LinkVisibility::VISIBILITY_PRIVATE;
    }

    public function isSafe(): bool
    {
        return $this->status === LinkStatus::SAFE;
    }

    public function isUnverified(): bool
    {
        return $this->status === LinkStatus::UNVERIFIED;
    }

    /**
     * Whether a visitor may be sent to this link through the outbound gateway.
     */
    public function isPublished(): bool
    {
        return $this->isSafe() && $this->isPublic();
    }

    public function platformLabel(): string
    {
        return ($this->platform ?? LinkPlatform::fromUrl((string) $this->url))->label();
    }

    /**
     * Host the visitor actually lands on, `www.` stripped.
     */
    public function destinationHost(): string
    {
        $host = mb_strtolower((string) parse_url((string) $this->url, PHP_URL_HOST));

        return preg_replace('/^www\./', '', rtrim($host, '.')) ?: '';
    }

    /**
     * Human title for the link. Legacy rows carry pipeline keys such as
     * `facebook_original` or `extra_otro_1` as their name, which mean nothing to
     * a visitor, so those fall back to the platform label.
     */
    public function displayName(): string
    {
        $name = trim((string) $this->name);

        if ($name === '' || preg_match('/^(extra_|link_)?(facebook|instagram|other|otro|whatsapp|telegram|web)(_.*)?$/i', $name)) {
            return $this->platformLabel();
        }

        return $name;
    }

    public function registerClick(): void
    {
        $this->forceFill([
            'clicks' => (int) $this->clicks + 1,
            'last_clicked_at' => now(),
        ])->saveQuietly();
    }
}
