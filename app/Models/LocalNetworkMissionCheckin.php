<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member's "Lo hice" on a mission: the action the network's health is measured by.
 */
class LocalNetworkMissionCheckin extends Model
{
    protected $fillable = [
        'local_network_mission_id',
        'user_id',
        'note',
    ];

    /**
     * @return BelongsTo<LocalNetworkMission, $this>
     */
    public function mission(): BelongsTo
    {
        return $this->belongsTo(LocalNetworkMission::class, 'local_network_mission_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
