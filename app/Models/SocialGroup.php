<?php

namespace App\Models;

use App\Traits\Geographical;
use App\Utils\Enums\SocialGroupStatus;
use App\Utils\Enums\SocialPlatform;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A community group (Facebook, WhatsApp, …) worth recommending to families with
 * a lost or found pet. Coverage is a circle: {@see $center_lat}/{@see $center_lng}
 * plus {@see $radius_km}. The rating is subjective, applied by a moderator.
 *
 * @property SocialPlatform $platform
 * @property Species $species
 * @property SocialGroupStatus $status
 * @property ?int $rating
 * @property ?float $center_lat
 * @property ?float $center_lng
 * @property int $radius_km
 */
class SocialGroup extends Model
{
    use Geographical;
    use HasFactory;
    use SoftDeletes;

    public const LATITUDE = 'center_lat';

    public const LONGITUDE = 'center_lng';

    protected $fillable = [
        'name',
        'platform',
        'url',
        'url_hash',
        'description',
        'species',
        'rating',
        'members_count',
        'area_label',
        'center_lat',
        'center_lng',
        'radius_km',
        'status',
        'notes',
        'created_by',
        'rated_by',
        'rated_at',
    ];

    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
            'species' => Species::class,
            'status' => SocialGroupStatus::class,
            'rating' => 'integer',
            'members_count' => 'integer',
            'center_lat' => 'float',
            'center_lng' => 'float',
            'radius_km' => 'integer',
            'rated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SocialGroup $group): void {
            $group->url_hash = self::hashUrl((string) $group->url);
        });
    }

    /**
     * Stable fingerprint of a group url, used to keep the directory free of
     * duplicates regardless of tracking params or trailing slashes.
     */
    public static function hashUrl(string $url): string
    {
        $url = trim(mb_strtolower($url));
        $url = preg_replace('/^https?:\/\//', '', $url) ?? $url;
        $url = preg_replace('/^www\./', '', $url) ?? $url;
        $url = preg_replace('/\?.*$/', '', $url) ?? $url;

        return hash('sha256', rtrim($url, '/'));
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function rater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rated_by');
    }

    /**
     * @param  Builder<SocialGroup>  $query
     * @return Builder<SocialGroup>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', SocialGroupStatus::ACTIVE->value);
    }

    /**
     * Groups that serve the given species, including the species-agnostic ones.
     *
     * @param  Builder<SocialGroup>  $query
     * @return Builder<SocialGroup>
     */
    public function scopeForSpecies(Builder $query, ?Species $species): Builder
    {
        if ($species === null || $species === Species::ANY) {
            return $query;
        }

        return $query->whereIn('species', [$species->value, Species::ANY->value]);
    }

    /**
     * Groups whose coverage circle contains the given point. Unlike a plain
     * radius search, the radius belongs to each group, not to the query.
     *
     * @param  Builder<SocialGroup>  $query
     * @return Builder<SocialGroup>
     */
    public function scopeCovering(Builder $query, float $latitude, float $longitude): Builder
    {
        return $query
            ->whereNotNull('center_lat')
            ->whereNotNull('center_lng')
            ->distance($latitude, $longitude)
            ->havingRaw('distance <= radius_km');
    }

    public function isFacebook(): bool
    {
        return $this->platform === SocialPlatform::FACEBOOK;
    }
}
