<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per sponsor, zone and placement serving history. Rotation is fair inside one
 * placement of one zone: a busy zone must not push a sponsor to the back of the
 * queue in an unrelated one.
 */
class SponsorRotationState extends Model
{
    use HasFactory;

    protected $fillable = [
        'sponsor_id',
        'zone_id',
        'placement_code',
        'last_served_at',
        'served_count',
    ];

    protected function casts(): array
    {
        return [
            'last_served_at' => 'datetime',
            'served_count' => 'integer',
        ];
    }

    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Sponsor::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }
}
