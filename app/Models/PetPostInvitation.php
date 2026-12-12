<?php

namespace App\Models;

use App\Services\Family\PostFamily;
use Database\Factories\PetPostInvitationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A one-use invitation to join a lost or found post as co-manager. Either a
 * link the holder shares (usually over WhatsApp; only the SHA-256 of the token
 * is stored and the link is shown once) or an invitation addressed to an
 * account by email, which only reaches that account's bell. Unknown emails get
 * a row too, so the holder cannot tell which addresses have an account.
 * Rules live in {@see PostFamily}.
 *
 * @property int $id
 * @property string $post_type
 * @property int $post_id
 * @property string $token_hash
 * @property ?string $invited_email_hash
 * @property ?string $invited_email_masked
 * @property ?int $invited_user_id
 * @property int $created_by_user_id
 * @property Carbon $expires_at
 * @property ?int $accepted_by_user_id
 * @property ?Carbon $accepted_at
 * @property ?Carbon $declined_at
 * @property ?Carbon $revoked_at
 * @property Carbon $created_at
 * @property-read LostPet|FoundPet|null $post
 * @property-read User $creator
 * @property-read ?User $acceptedBy
 * @property-read ?User $invitedUser
 */
class PetPostInvitation extends Model
{
    /** @use HasFactory<PetPostInvitationFactory> */
    use HasFactory;

    protected $fillable = [
        'post_type',
        'post_id',
        'token_hash',
        'invited_email_hash',
        'invited_email_masked',
        'invited_user_id',
        'created_by_user_id',
        'expires_at',
        'accepted_by_user_id',
        'accepted_at',
        'declined_at',
        'revoked_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'declined_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function post(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function acceptedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function invitedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_user_id');
    }

    /**
     * Addressed to an email rather than shared as a link.
     */
    public function isForAccount(): bool
    {
        return $this->invited_email_hash !== null;
    }

    /**
     * Not used, declined, revoked or expired yet.
     */
    public function isPending(): bool
    {
        return $this->accepted_at === null
            && $this->declined_at === null
            && $this->revoked_at === null
            && $this->expires_at->isFuture();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('accepted_at')
            ->whereNull('declined_at')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now());
    }
}
