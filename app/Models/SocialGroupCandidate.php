<?php

namespace App\Models;

use App\Utils\Enums\SocialGroupCandidateStatus;
use App\Utils\Enums\SocialPlatform;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A group surfaced by an AI discovery run, awaiting root review. Rejected and
 * skipped rows are kept forever so the same url never resurfaces in a later run.
 *
 * @property SocialPlatform $platform
 * @property Species $species
 * @property SocialGroupCandidateStatus $status
 * @property int $confidence
 * @property ?float $center_lat
 * @property ?float $center_lng
 * @property ?int $radius_km
 */
class SocialGroupCandidate extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'platform',
        'url',
        'url_hash',
        'description',
        'species',
        'area_label',
        'center_lat',
        'center_lng',
        'radius_km',
        'confidence',
        'query',
        'social_group_search_id',
        'status',
        'social_group_id',
        'discovered_by',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
            'species' => Species::class,
            'status' => SocialGroupCandidateStatus::class,
            'confidence' => 'integer',
            'center_lat' => 'float',
            'center_lng' => 'float',
            'radius_km' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SocialGroupCandidate $candidate): void {
            $candidate->url_hash = SocialGroup::hashUrl((string) $candidate->url);
        });
    }

    public function socialGroup(): BelongsTo
    {
        return $this->belongsTo(SocialGroup::class);
    }

    public function search(): BelongsTo
    {
        return $this->belongsTo(SocialGroupSearch::class, 'social_group_search_id');
    }

    public function discoverer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'discovered_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @param  Builder<SocialGroupCandidate>  $query
     * @return Builder<SocialGroupCandidate>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', SocialGroupCandidateStatus::PENDING->value);
    }

    public function isPending(): bool
    {
        return $this->status === SocialGroupCandidateStatus::PENDING;
    }
}
