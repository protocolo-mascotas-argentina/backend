<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SponsorContractZone extends Model
{
    use HasFactory;

    protected $fillable = [
        'contract_id',
        'zone_id',
    ];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(SponsorContract::class, 'contract_id');
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'zone_id');
    }
}
