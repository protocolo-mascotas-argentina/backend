<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aggregated operational counters. Nothing here identifies a visitor: no user
 * id, ip, coordinates or device data is ever stored.
 */
class SponsorDailyMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'date',
        'sponsor_id',
        'contract_id',
        'zone_id',
        'placement_code',
        'impressions',
        'clicks',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'impressions' => 'integer',
            'clicks' => 'integer',
        ];
    }

    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Sponsor::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(SponsorContract::class, 'contract_id');
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }
}
