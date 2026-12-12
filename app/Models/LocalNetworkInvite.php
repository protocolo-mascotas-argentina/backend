<?php

namespace App\Models;

use App\Utils\Enums\LocalNetworkInviteStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * @property string $token
 * @property LocalNetworkInviteStatus $status
 * @property ?Carbon $expires_at
 * @property-read LocalNetwork $localNetwork
 * @property-read ?User $user
 */
class LocalNetworkInvite extends Model
{
    use HasFactory;

    protected $fillable = [
        'local_network_id',
        'token',
        'email',
        'name',
        'user_id',
        'source_lost_pet_id',
        'status',
        'invited_by',
        'sent_at',
        'accepted_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => LocalNetworkInviteStatus::class,
            'sent_at' => 'datetime',
            'accepted_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (LocalNetworkInvite $invite): void {
            if (empty($invite->token)) {
                $invite->token = Str::random(48);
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
     * @return BelongsTo<User, $this>
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function signedUrl(): string
    {
        return URL::temporarySignedRoute(
            'local-network.invite.show',
            $this->expires_at ?? now()->addDays(14),
            ['token' => $this->token],
        );
    }

    public function optOutUrl(): string
    {
        return URL::signedRoute('local-network.invite.opt-out', ['token' => $this->token]);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isPending(): bool
    {
        return $this->status === LocalNetworkInviteStatus::Pending && ! $this->isExpired();
    }
}
