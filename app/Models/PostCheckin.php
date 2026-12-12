<?php

namespace App\Models;

use App\Utils\Enums\PostCheckinAnswer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A "are you still there?" check-in that a moderator sends to the person behind
 * a pet post. It carries an opaque token so they can answer straight from the
 * email without logging in.
 *
 * @property int $id
 * @property string $post_type
 * @property int $post_id
 * @property ?int $pet_id
 * @property ?int $user_id
 * @property string $email
 * @property ?string $name
 * @property string $token
 * @property ?Carbon $expires_at
 * @property ?Carbon $sent_at
 * @property ?int $sent_by_user_id
 * @property ?Carbon $opened_at
 * @property ?PostCheckinAnswer $answer
 * @property ?string $note
 * @property ?Carbon $responded_at
 * @property-read LostPet|FoundPet|SeenPet|null $post
 * @property-read ?Pet $pet
 */
class PostCheckin extends Model
{
    use HasFactory;

    protected $fillable = [
        'post_type',
        'post_id',
        'pet_id',
        'user_id',
        'email',
        'name',
        'token',
        'expires_at',
        'sent_at',
        'sent_by_user_id',
        'opened_at',
        'answer',
        'note',
        'responded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'answer' => PostCheckinAnswer::class,
            'expires_at' => 'datetime',
            'sent_at' => 'datetime',
            'opened_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (PostCheckin $checkin): void {
            if (empty($checkin->token)) {
                $checkin->token = Str::random(48);
            }
        });
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function post(): MorphTo
    {
        return $this->morphTo();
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sentBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by_user_id');
    }

    public function isAnswered(): bool
    {
        return $this->responded_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Still waiting on the person: sent, not answered and not stale.
     */
    public function isPending(): bool
    {
        return ! $this->isAnswered() && ! $this->isExpired();
    }

    /**
     * Check-ins the person answered.
     *
     * @param  Builder<PostCheckin>  $query
     */
    public function scopeAnswered(Builder $query): void
    {
        $query->whereNotNull('responded_at');
    }

    /**
     * Sent, still usable and still unanswered.
     *
     * @param  Builder<PostCheckin>  $query
     */
    public function scopeAwaitingAnswer(Builder $query): void
    {
        $query->whereNotNull('sent_at')
            ->whereNull('responded_at')
            ->where(fn (Builder $window) => $window->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /**
     * The link ran out before anyone answered.
     *
     * @param  Builder<PostCheckin>  $query
     */
    public function scopeStale(Builder $query): void
    {
        $query->whereNull('responded_at')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now());
    }

    /**
     * What kind of case we asked about, for the moderator listing.
     */
    public function postTypeLabel(): string
    {
        return match ($this->post_type) {
            LostPet::class => 'Perdido',
            FoundPet::class => 'Encontrado',
            SeenPet::class => 'Avistado',
            default => 'Publicación',
        };
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->isAnswered() => 'Respondido',
            $this->isExpired() => 'Venció sin respuesta',
            default => 'Esperando respuesta',
        };
    }

    public function statusBadgeClass(): string
    {
        return match (true) {
            $this->isAnswered() => 'dui-badge-success',
            $this->isExpired() => 'dui-badge-ghost',
            default => 'dui-badge-warning',
        };
    }

    public function url(): string
    {
        return route('post-checkin.show', ['postCheckin' => $this->token]);
    }

    public function recipientName(): string
    {
        $name = trim((string) $this->name);

        return $name !== '' ? $name : 'Hola';
    }
}
