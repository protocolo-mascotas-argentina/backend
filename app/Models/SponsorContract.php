<?php

namespace App\Models;

use App\Utils\Enums\SponsorContractStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SponsorContract extends Model
{
    use HasFactory;

    protected $fillable = [
        'sponsor_id',
        'reference',
        'package_code',
        'status',
        'starts_at',
        'ends_at',
        'currency',
        'agreed_amount',
        'internal_notes',
        'overlap_reason',
        'suspended_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SponsorContractStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'suspended_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'agreed_amount' => 'decimal:2',
        ];
    }

    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Sponsor::class);
    }

    public function zones(): BelongsToMany
    {
        return $this->belongsToMany(Zone::class, 'sponsor_contract_zones', 'contract_id', 'zone_id')
            ->withTimestamps();
    }

    public function placements(): HasMany
    {
        return $this->hasMany(SponsorContractPlacement::class, 'contract_id');
    }

    public function creatives(): HasMany
    {
        return $this->hasMany(SponsorCreative::class, 'contract_id');
    }

    /**
     * Date awareness lives in the query, not in the stored status, so a stale
     * status or a failed scheduler can never serve expired inventory.
     */
    public function scopeWithinPeriod(Builder $query, ?\DateTimeInterface $moment = null): Builder
    {
        $moment ??= now();

        return $query
            ->where('starts_at', '<=', $moment)
            ->where('ends_at', '>', $moment);
    }

    public function scopeServable(Builder $query): Builder
    {
        return $query->where('status', SponsorContractStatus::Active)->withinPeriod();
    }

    public function isWithinPeriod(?\DateTimeInterface $moment = null): bool
    {
        $moment ??= now();

        return $this->starts_at <= $moment && $this->ends_at > $moment;
    }

    public function isServable(?\DateTimeInterface $moment = null): bool
    {
        return $this->status === SponsorContractStatus::Active && $this->isWithinPeriod($moment);
    }

    /**
     * @return array<int, string>
     */
    public function placementCodes(): array
    {
        return $this->placements->pluck('placement_code')->all();
    }

    public function hasPlacement(string $placementCode): bool
    {
        return $this->placements()->where('placement_code', $placementCode)->exists();
    }

    public function hasZone(int $zoneId): bool
    {
        return $this->zones()->where('zones.id', $zoneId)->exists();
    }
}
