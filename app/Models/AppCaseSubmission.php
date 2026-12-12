<?php

namespace App\Models;

use App\Enums\PetPostKind;
use Database\Factories\AppCaseSubmissionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * A lost or found case sent from the phone app, waiting for its family to
 * confirm the e-mail with the code we sent, and afterwards the link between
 * the phone's case (author key + case id) and the post it became.
 *
 * Nothing is public until the code is confirmed: the case waits in a
 * {@see PostDraft} under its event id, photos included, and both are purged
 * after {@see self::RETENTION_DAYS} if nobody confirms.
 *
 * @property int $id
 * @property string $token_hash
 * @property string $author_key
 * @property string $case_id
 * @property string $kind
 * @property string $email
 * @property int|null $post_draft_id
 * @property int|null $user_id
 * @property int|null $form_submission_id
 * @property string|null $code_hash
 * @property Carbon|null $code_expires_at
 * @property int $code_attempts
 * @property int $resends
 * @property string|null $ip_address
 * @property string|null $failure
 * @property Carbon|null $verified_at
 * @property Carbon|null $closed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class AppCaseSubmission extends Model
{
    /** @use HasFactory<AppCaseSubmissionFactory> */
    use HasFactory;

    use Prunable;

    public const int RETENTION_DAYS = 7;

    public const string KIND_LOST = 'L';

    public const string KIND_FOUND = 'F';

    protected $fillable = [
        'token_hash',
        'author_key',
        'case_id',
        'kind',
        'email',
        'post_draft_id',
        'user_id',
        'form_submission_id',
        'code_hash',
        'code_expires_at',
        'code_attempts',
        'resends',
        'ip_address',
        'failure',
        'verified_at',
        'closed_at',
    ];

    protected $hidden = ['token_hash', 'code_hash'];

    protected function casts(): array
    {
        return [
            'code_expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'closed_at' => 'datetime',
            'code_attempts' => 'integer',
            'resends' => 'integer',
        ];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function findByToken(string $token): ?self
    {
        return static::query()->where('token_hash', self::hashToken($token))->first();
    }

    /**
     * @return BelongsTo<PostDraft, $this>
     */
    public function postDraft(): BelongsTo
    {
        return $this->belongsTo(PostDraft::class);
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

    public function postKind(): PetPostKind
    {
        return $this->kind === self::KIND_FOUND ? PetPostKind::Found : PetPostKind::Lost;
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    /**
     * The post this case became, once processing created it.
     */
    public function post(): LostPet|FoundPet|null
    {
        $post = $this->formSubmission?->reportable;

        return $post instanceof LostPet || $post instanceof FoundPet ? $post : null;
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('verified_at');
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()
            ->whereNull('verified_at')
            ->where('created_at', '<', now()->subDays(self::RETENTION_DAYS));
    }

    /**
     * The draft holds the staged photos; deleting it here keeps them from
     * outliving the case by a day.
     */
    protected function pruning(): void
    {
        $draft = $this->postDraft;

        if ($draft !== null && $draft->submitted_at === null) {
            Storage::disk('public')->deleteDirectory('uploads/'.$draft->event_id);
            $draft->delete();
        }
    }
}
