<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

/**
 * A line in an inbox conversation. Post threads keep pointing `messageable` at
 * the post so per-post counters keep working; staff threads point it at the
 * conversation. The contact columns (name, nin, mobile...) are only filled on
 * legacy messages left by guests before the inbox had threads.
 *
 * @property int $id
 * @property ?int $conversation_id
 * @property ?int $user_id
 * @property bool $sent_as_staff
 * @property ?array<int, string> $flags
 * @property string $body
 */
class Message extends Model
{
    use HasFactory;

    public const FLAG_LINK = 'link';

    public const FLAG_PAYMENT = 'payment';

    protected $fillable = [
        'conversation_id',
        'user_id',
        'sent_as_staff',
        'name',
        'nin',
        'mobile',
        'instagram',
        'email',
        'body',
        'flags',
        'internal',
        'read_at',
        'created_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'datetime',
        'read_at' => 'datetime',
        'sent_as_staff' => 'boolean',
        'flags' => 'array',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function messageable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<MessageReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(MessageReport::class);
    }

    /**
     * Messages the given member did not write themselves: the other side's,
     * the team's, and anonymous legacy ones.
     *
     * @param  Builder<Message>  $query
     * @return Builder<Message>
     */
    public function scopeAuthoredByOthersThan(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->whereNull('user_id')
                ->orWhere('user_id', '!=', $user->id)
                ->orWhere('sent_as_staff', true);
        });
    }

    public function isAuthoredBy(User $user): bool
    {
        return ! $this->sent_as_staff && $this->user_id === $user->id;
    }

    /**
     * The name the reader sees: the team never exposes which moderator wrote.
     */
    /**
     * Given the thread, a line from the family side reads "Familia de Toby ·
     * Juan" to the person who wrote in, so they know who answered for the post.
     */
    public function authorNameFor(?User $viewer = null, ?Conversation $conversation = null): string
    {
        if ($this->sent_as_staff) {
            $staffView = $viewer?->can('manage messages') ?? false;

            return $staffView && $this->user
                ? 'Equipo Misión Mascota ('.$this->user->name.')'
                : 'Equipo Misión Mascota';
        }

        if ($conversation?->isPostThread()
            && $this->user instanceof User
            && $conversation->starter_id !== $this->user_id
            && ! ($viewer instanceof User && $conversation->isFamilySide($viewer))) {
            $petName = $conversation->pet()?->name;

            return ($petName ? "Familia de {$petName}" : 'Familia de la publicación').' · '.Str::before($this->user->name, ' ');
        }

        return $this->user?->name ?: ($this->name ?: 'Anónimo');
    }

    public function hasFlag(string $flag): bool
    {
        return in_array($flag, $this->flags ?? [], true);
    }

    public function mentionsMoney(): bool
    {
        return $this->hasFlag(self::FLAG_PAYMENT);
    }

    public function hasUnverifiedLinks(): bool
    {
        return $this->hasFlag(self::FLAG_LINK);
    }

    public function isFlagged(): bool
    {
        return ! empty($this->flags);
    }

    public function containsUrl(): bool
    {
        $string = $this->body;
        $urlPattern = '/\b((https?:\/\/|www\.)[-a-zA-Z0-9@:%._\+~#=]{2,256}\.[a-z]{2,6}\b([-a-zA-Z0-9@:%_\+.~#?&\/\/=]*))/i';

        return preg_match($urlPattern, $string) === 1;
    }
}
