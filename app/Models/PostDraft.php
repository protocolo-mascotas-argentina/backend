<?php

namespace App\Models;

use App\Enums\PetPostKind;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * A quick lost or found post on its way to being published. A guest can fill
 * the form before having an account, so what they typed waits here, under the
 * same event id as the photos they staged, until they sign up and publish.
 *
 * The payload is what the person typed, not yet a form submission: it becomes
 * one, once, when the post is published.
 *
 * @property int $id
 * @property string $event_id
 * @property FormType $form_type
 * @property int|null $user_id
 * @property array<string, mixed>|null $payload
 * @property int $attempts
 * @property array{source: string, subject: string|null, estimates: array<string, array{payload: array<string, mixed>, confidence: int, reason: ?string, guess: array<string, mixed>}>, problems?: list<string>, at: string}|null $ai_check
 * @property int|null $form_submission_id
 * @property Carbon|null $submitted_at
 * @property Carbon|null $completion_reminded_at
 * @property Carbon|null $completion_last_call_at
 * @property Carbon|null $verify_reminded_at
 * @property Carbon|null $hidden_unverified_at
 * @property Carbon|null $broadcast_held_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class PostDraft extends Model
{
    use HasFactory;
    use Prunable;

    /**
     * Days a draft that nobody published is kept, photos included.
     */
    public const RETENTION_DAYS = 7;

    /**
     * Days the draft of a post hidden for an unconfirmed e-mail is kept, so
     * confirming late still shows the post again. Matches the wait before
     * unconfirmed accounts that own nothing are deleted.
     */
    public const HIDDEN_RETENTION_DAYS = 30;

    protected $fillable = [
        'event_id',
        'form_type',
        'user_id',
        'payload',
        'attempts',
        'ai_check',
        'form_submission_id',
        'submitted_at',
        'completion_reminded_at',
        'completion_last_call_at',
        'verify_reminded_at',
        'hidden_unverified_at',
        'broadcast_held_at',
    ];

    protected function casts(): array
    {
        return [
            'form_type' => FormType::class,
            'payload' => 'array',
            'ai_check' => 'array',
            'submitted_at' => 'datetime',
            'completion_reminded_at' => 'datetime',
            'completion_last_call_at' => 'datetime',
            'verify_reminded_at' => 'datetime',
            'hidden_unverified_at' => 'datetime',
            'broadcast_held_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<FormSubmission, $this>
     */
    public function formSubmission(): BelongsTo
    {
        return $this->belongsTo(FormSubmission::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('submitted_at');
    }

    public function kind(): PetPostKind
    {
        return in_array($this->form_type, [FormType::FOUND_DOG, FormType::FOUND_CAT], true)
            ? PetPostKind::Found
            : PetPostKind::Lost;
    }

    public function species(): Species
    {
        return $this->form_type->species() ?? Species::DOG;
    }

    /**
     * Whether the person already sent the form once, so publishing only waits
     * on the account.
     */
    public function isFilled(): bool
    {
        return ! empty($this->payload);
    }

    /**
     * The phone the person already typed twice when they sent this draft, so
     * it is not asked again once their account is ready (users.phone is only
     * written when the post is published).
     */
    public function confirmedPhone(): ?string
    {
        $phone = trim((string) ($this->payload['contact_phone'] ?? ''));

        return $phone === '' ? null : $phone;
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()
            ->where('updated_at', '<', now()->subDays(self::RETENTION_DAYS))
            ->where(fn (Builder $query) => $query
                ->whereNull('hidden_unverified_at')
                ->orWhere('hidden_unverified_at', '<', now()->subDays(self::HIDDEN_RETENTION_DAYS)));
    }

    /**
     * A draft nobody published leaves its staged photos behind; a published
     * one handed them to the post.
     */
    protected function pruning(): void
    {
        if ($this->submitted_at === null) {
            Storage::disk('public')->deleteDirectory('uploads/'.$this->event_id);
        }
    }
}
