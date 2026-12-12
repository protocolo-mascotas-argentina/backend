<?php

namespace App\Models;

use App\Enums\MatchAlertReason;
use App\Settings\MatchingSettings;
use App\Traits\HasPublicReference;
use App\Traits\RescuedByHumans;
use App\Traits\Votable;
use BeyondCode\Comments\Comment;
use BeyondCode\Comments\Contracts\Commentator;
use BeyondCode\Comments\Traits\HasComments;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $notified_at
 * @property MatchAlertReason|null $alert_reason
 * @property float|null $photo_score
 * @property Carbon|null $owner_dismissed_at
 */
class PetComparison extends Model
{
    use HasComments;
    use HasFactory;
    use HasPublicReference;
    use RescuedByHumans;
    use Votable;

    protected $fillable = [
        'lost_pet_id',
        'found_pet_id',
        'votes_balance',
        'match',
        'score',
        'distance',
        'version',
        'notified_at',
        'alert_reason',
        'photo_score',
        'notification_sent_at',
        'owner_dismissed_at',
        'rescued_at',
        'rescued_by_user_id',
    ];

    protected $appends = ['is_compatible', 'url'];

    protected function casts(): array
    {
        return [
            'notification_sent_at' => 'datetime',
            'notified_at' => 'datetime',
            'alert_reason' => MatchAlertReason::class,
            'photo_score' => 'float',
            'owner_dismissed_at' => 'datetime',
            'rescued_at' => 'datetime',
        ];
    }

    public function getIsCompatibleAttribute()
    {
        return $this->isRescued() || $this->match >= app(MatchingSettings::class)->matchThreshold;
    }

    public function getUrlAttribute()
    {
        return route('pet.matches.show', $this->id);
    }

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($model) {
            logger()->info("Detaching voters for PETCOMPARISON_ID={$model->id}");
            $model->voters()->detach();
            $model->comments()->delete();
        });
    }

    /**
     * @return BelongsTo<LostPet, $this>
     */
    public function lostPet(): BelongsTo
    {
        return $this->belongsTo(LostPet::class);
    }

    /**
     * @return BelongsTo<FoundPet, $this>
     */
    public function foundPet(): BelongsTo
    {
        return $this->belongsTo(FoundPet::class);
    }

    /**
     * Every photo similarity recorded for the found post, against any lost
     * post. Eager-loadable; {@see photoSimilarityScore()} picks this pair's.
     *
     * @return HasMany<PetPhotoSimilarity, $this>
     */
    public function counterpartPhotoSimilarities(): HasMany
    {
        return $this->hasMany(PetPhotoSimilarity::class, 'counterpart_id', 'found_pet_id')
            ->where('counterpart_type', (new FoundPet)->getMorphClass());
    }

    /**
     * Alerted because its photos looked alike while the structural match sat
     * just below the threshold.
     */
    public function isPhotoEscalated(): bool
    {
        return $this->alert_reason === MatchAlertReason::Photo;
    }

    public function photoSimilarityScore(): ?float
    {
        return $this->counterpartPhotoSimilarities
            ->where('lost_pet_id', $this->lost_pet_id)
            ->max('score');
    }

    /**
     * A comment left on the coincidence. The package helper hands back a bare
     * Model, and every caller needs the comment itself, so this wraps it.
     */
    public function commentBy(?User $user, string $body): Comment
    {
        $comment = new Comment([
            'comment' => $body,
            'is_approved' => $user instanceof Commentator ? ! $user->needsCommentApproval($this) : false,
            'user_id' => $user?->getKey(),
        ]);

        $this->comments()->save($comment);

        return $comment;
    }

    /**
     * The case this comparison turned into, if it was ever whitelisted. A
     * closed one is what tells the list that the coincidence was already
     * worked on.
     *
     * @return HasOne<MatchCase, $this>
     */
    public function matchCase(): HasOne
    {
        return $this->hasOne(MatchCase::class);
    }

    /**
     * A coincidence the team already resolved: the list shows it desaturated
     * so a visitor can tell at a glance that it was worked on and that voting
     * no longer changes anything.
     */
    public function hasClosedCase(): bool
    {
        return $this->matchCase instanceof MatchCase && $this->matchCase->state->isTerminal();
    }

    public function caseStateLabel(): ?string
    {
        return $this->matchCase?->state->label();
    }

    /**
     * Days the pet would have spent on the street: from the day it was lost to
     * the day it was found. Null while either date is missing.
     */
    public function streetDays(): ?int
    {
        $lostAt = $this->lostPet?->lost_at;
        $foundAt = $this->foundPet?->found_at;

        if ($lostAt === null || $foundAt === null) {
            return null;
        }

        return (int) $lostAt->diffInDays($foundAt);
    }

    public function hasNotificationBeenSent(): bool
    {
        return ! is_null($this->notification_sent_at);
    }

    /**
     * The family behind one of the posts looked at the pair and said it is
     * not their pet: it stays listed, but is never suggested again.
     */
    public function isOwnerDismissed(): bool
    {
        return $this->owner_dismissed_at !== null;
    }

    public static function referencePrefix(): string
    {
        return 'MMS';
    }

    public function __toString()
    {
        return "COMPARATIVA {$this->reference()} PERDIDO_ID:'{$this->lost_pet_id}' ENCONTRADO_ID:'{$this->found_pet_id}' (puntaje {$this->score})";
    }
}
