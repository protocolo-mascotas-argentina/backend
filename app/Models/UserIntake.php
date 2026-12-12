<?php

namespace App\Models;

use App\Enums\UserIdentity;
use App\Enums\UserIntent;
use Database\Factories\UserIntakeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * What an account without posts told us about itself on the "contanos sobre
 * vos" wall: why it joined and who it is. Also tracks the "más tarde" snoozes
 * and the one manual follow-up email.
 *
 * @property int $id
 * @property int $user_id
 * @property Collection<int, string>|null $intents
 * @property string|null $intent_other
 * @property UserIdentity|null $identity
 * @property string|null $identity_other
 * @property string|null $business_name
 * @property string|null $business_locality
 * @property string|null $business_contact
 * @property string|null $about What the account wrote about itself at signup; admins only.
 * @property Carbon|null $answered_at
 * @property Carbon|null $snoozed_until
 * @property int $snooze_count
 * @property Carbon|null $followup_sent_at
 * @property-read User $user
 */
class UserIntake extends Model
{
    /** @use HasFactory<UserIntakeFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'intents',
        'intent_other',
        'identity',
        'identity_other',
        'business_name',
        'business_locality',
        'business_contact',
        'about',
        'answered_at',
        'snoozed_until',
        'snooze_count',
        'followup_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'intents' => 'collection',
            'identity' => UserIdentity::class,
            'answered_at' => 'datetime',
            'snoozed_until' => 'datetime',
            'snooze_count' => 'integer',
            'followup_sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return Collection<int, UserIntent>
     */
    public function intentCases(): Collection
    {
        return collect($this->intents ?? [])
            ->map(fn (string $value): ?UserIntent => UserIntent::tryFrom($value))
            ->filter()
            ->sortBy(fn (UserIntent $intent): int => array_search($intent, UserIntent::cases(), true))
            ->values();
    }

    public function hasIntent(UserIntent $intent): bool
    {
        return in_array($intent->value, $this->intents?->all() ?? [], true);
    }

    public function isAnswered(): bool
    {
        return $this->answered_at !== null;
    }

    public function isSnoozed(): bool
    {
        return $this->snoozed_until !== null && $this->snoozed_until->isFuture();
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeAnswered(Builder $query): void
    {
        $query->whereNotNull('answered_at');
    }
}
