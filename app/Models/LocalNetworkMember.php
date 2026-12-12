<?php

namespace App\Models;

use App\Utils\Enums\LocalNetworkMemberRole;
use App\Utils\Enums\LocalNetworkMemberStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $user_id
 * @property LocalNetworkMemberRole $role
 * @property LocalNetworkMemberStatus $status
 * @property ?string $referral_code
 * @property ?int $referred_by_member_id
 * @property-read LocalNetwork $localNetwork
 * @property-read ?User $user
 */
class LocalNetworkMember extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'local_network_id',
        'user_id',
        'role',
        'status',
        'referral_code',
        'referred_by_member_id',
        'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'role' => LocalNetworkMemberRole::class,
            'status' => LocalNetworkMemberStatus::class,
            'joined_at' => 'datetime',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (LocalNetworkMember $member): void {
            if (empty($member->referral_code)) {
                do {
                    $code = Str::lower(Str::random(10));
                } while (static::withTrashed()->where('referral_code', $code)->exists());

                $member->referral_code = $code;
            }
        });
    }

    /**
     * @return BelongsTo<LocalNetwork, $this>
     */
    public function localNetwork(): BelongsTo
    {
        return $this->belongsTo(LocalNetwork::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'referred_by_member_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function referrals(): HasMany
    {
        return $this->hasMany(self::class, 'referred_by_member_id');
    }

    public function isActive(): bool
    {
        return $this->status === LocalNetworkMemberStatus::Active;
    }

    public function referralUrl(): string
    {
        return $this->localNetwork->joinUrl($this);
    }
}
