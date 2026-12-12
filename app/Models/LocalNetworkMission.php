<?php

namespace App\Models;

use App\Utils\Enums\LocalNetworkMissionStatus;
use App\Utils\Enums\LocalNetworkMissionTemplate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A small, concrete ask members can take on for one of the network's cases.
 *
 * @property int $id
 * @property ?int $pet_id
 * @property LocalNetworkMissionTemplate $template
 * @property LocalNetworkMissionStatus $status
 * @property-read LocalNetwork $localNetwork
 */
class LocalNetworkMission extends Model
{
    use HasFactory;

    protected $fillable = [
        'local_network_id',
        'pet_id',
        'template',
        'title',
        'body',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'template' => LocalNetworkMissionTemplate::class,
            'status' => LocalNetworkMissionStatus::class,
        ];
    }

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
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<LocalNetworkMissionCheckin, $this>
     */
    public function checkins(): HasMany
    {
        return $this->hasMany(LocalNetworkMissionCheckin::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', LocalNetworkMissionStatus::Open->value);
    }

    public function isOpen(): bool
    {
        return $this->status === LocalNetworkMissionStatus::Open;
    }
}
