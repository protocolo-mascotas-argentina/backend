<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A pet case (MMN) a network has taken on. The first one usually seeds it.
 *
 * @property int $pet_id
 * @property-read Pet $pet
 */
class LocalNetworkCase extends Model
{
    protected $fillable = [
        'local_network_id',
        'pet_id',
        'added_by',
    ];

    /**
     * @return BelongsTo<LocalNetwork, $this>
     */
    public function localNetwork(): BelongsTo
    {
        return $this->belongsTo(LocalNetwork::class);
    }

    /**
     * @return BelongsTo<Pet, $this>
     */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }
}
