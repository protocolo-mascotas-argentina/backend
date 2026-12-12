<?php

namespace App\Models;

use App\Utils\Enums\LocalNetworkMemberStatus;
use App\Utils\Enums\LocalNetworkOrigin;
use App\Utils\Enums\LocalNetworkStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $name
 * @property ?string $area_label
 * @property float $center_lat
 * @property float $center_lng
 * @property int $radius_km
 * @property LocalNetworkStatus $status
 * @property ?LocalNetworkOrigin $origin
 */
class LocalNetwork extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'area_label',
        'zone_id',
        'center_lat',
        'center_lng',
        'radius_km',
        'status',
        'origin',
        'primary_lost_pet_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'center_lat' => 'float',
            'center_lng' => 'float',
            'radius_km' => 'integer',
            'status' => LocalNetworkStatus::class,
            'origin' => LocalNetworkOrigin::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<LostPet, $this>
     */
    public function primaryLostPet(): BelongsTo
    {
        return $this->belongsTo(LostPet::class, 'primary_lost_pet_id');
    }

    /**
     * @return BelongsTo<Zone, $this>
     */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    /**
     * @return HasMany<LocalNetworkCase, $this>
     */
    public function cases(): HasMany
    {
        return $this->hasMany(LocalNetworkCase::class);
    }

    /**
     * @return BelongsToMany<Pet, $this>
     */
    public function pets(): BelongsToMany
    {
        return $this->belongsToMany(Pet::class, 'local_network_cases')->withTimestamps();
    }

    /**
     * @return HasMany<LocalNetworkMission, $this>
     */
    public function missions(): HasMany
    {
        return $this->hasMany(LocalNetworkMission::class);
    }

    /**
     * @return HasMany<LocalNetworkMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(LocalNetworkMember::class);
    }

    /**
     * @return HasMany<LocalNetworkInvite, $this>
     */
    public function invites(): HasMany
    {
        return $this->hasMany(LocalNetworkInvite::class);
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->where('user_id', $user->id)->exists();
    }

    public function memberFor(?User $user): ?LocalNetworkMember
    {
        if ($user === null) {
            return null;
        }

        return $this->members()->where('user_id', $user->id)->first();
    }

    /**
     * Networks a stranger can reach by link: still forming or already active.
     */
    public function isJoinable(): bool
    {
        return in_array($this->status, [LocalNetworkStatus::Forming, LocalNetworkStatus::Active], true);
    }

    public function isForming(): bool
    {
        return $this->status === LocalNetworkStatus::Forming;
    }

    public function activeMembersCount(): int
    {
        return $this->members()->where('status', LocalNetworkMemberStatus::Active->value)->count();
    }

    public function joinUrl(?LocalNetworkMember $referrer = null): string
    {
        return route('local-network.join.show', array_filter([
            'localNetwork' => $this,
            'ref' => $referrer?->referral_code,
        ]));
    }
}
