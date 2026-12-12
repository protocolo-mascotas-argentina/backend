<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SponsorContractPlacement extends Model
{
    use HasFactory;

    protected $fillable = [
        'contract_id',
        'placement_code',
    ];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(SponsorContract::class, 'contract_id');
    }
}
