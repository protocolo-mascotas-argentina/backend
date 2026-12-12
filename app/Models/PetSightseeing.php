<?php

namespace App\Models;

use App\Enums\MatchAlertReason;
use App\Settings\MatchingSettings;
use App\Traits\HasPublicReference;
use App\Traits\RescuedByHumans;
use App\Traits\Votable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $notified_at
 * @property Carbon|null $sighter_notified_at
 * @property Carbon|null $sighter_emailed_at
 * @property MatchAlertReason|null $alert_reason
 * @property float|null $photo_score
 * @property Carbon|null $owner_dismissed_at
 * @property Carbon|null $emailed_at
 */
class PetSightseeing extends Model
{
    use HasFactory, HasPublicReference, RescuedByHumans, Votable;

    protected $fillable = [
        'lost_pet_id',
        'seen_pet_id',
        'votes_balance',
        'match',
        'score',
        'distance',
        'version',
        'notified_at',
        'sighter_notified_at',
        'sighter_emailed_at',
        'alert_reason',
        'photo_score',
        'emailed_at',
        'owner_dismissed_at',
        'rescued_at',
        'rescued_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'notified_at' => 'datetime',
            'sighter_notified_at' => 'datetime',
            'sighter_emailed_at' => 'datetime',
            'emailed_at' => 'datetime',
            'alert_reason' => MatchAlertReason::class,
            'photo_score' => 'float',
            'owner_dismissed_at' => 'datetime',
            'rescued_at' => 'datetime',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($model) {
            logger()->info("Detaching voters for PETSIGHTSEEING_ID={$model->id}");
            $model->voters()->detach();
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
     * @return BelongsTo<SeenPet, $this>
     */
    public function seenPet(): BelongsTo
    {
        return $this->belongsTo(SeenPet::class);
    }

    /**
     * Every photo similarity recorded for the seen post, against any lost
     * post. Eager-loadable; {@see photoSimilarityScore()} picks this pair's.
     *
     * @return HasMany<PetPhotoSimilarity, $this>
     */
    public function counterpartPhotoSimilarities(): HasMany
    {
        return $this->hasMany(PetPhotoSimilarity::class, 'counterpart_id', 'seen_pet_id')
            ->where('counterpart_type', (new SeenPet)->getMorphClass());
    }

    /**
     * What the sighter said about this look-alike from their follow-up page.
     *
     * @return HasMany<SighterVerdict, $this>
     */
    public function sighterVerdicts(): HasMany
    {
        return $this->hasMany(SighterVerdict::class);
    }

    /**
     * Freshest sighting first, so urgent ones lead and a capped list keeps them.
     *
     * @param  Builder<PetSightseeing>  $query
     * @return Builder<PetSightseeing>
     */
    public function scopeFreshestFirst(Builder $query): Builder
    {
        return $query->orderByDesc(
            SeenPet::select('seen_at')->whereColumn('seen_pets.id', 'pet_sightseeings.seen_pet_id')
        )->orderByDesc('pet_sightseeings.id');
    }

    public function photoSimilarityScore(): ?float
    {
        return $this->counterpartPhotoSimilarities
            ->where('lost_pet_id', $this->lost_pet_id)
            ->max('score');
    }

    /**
     * A sighting is urgent while it is fresh: past the window the animal has
     * likely moved on, so it is listed but no longer worth an alert.
     */
    public function isUrgent(): bool
    {
        $seenAt = $this->seenPet?->seen_at;

        return $seenAt !== null
            && $seenAt->greaterThanOrEqualTo(now()->subHours(app(MatchingSettings::class)->urgentSightingHours));
    }

    /**
     * Alerted because its photos looked alike while the structural match sat
     * just below the threshold.
     */
    public function isPhotoEscalated(): bool
    {
        return $this->alert_reason === MatchAlertReason::Photo;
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
        return 'MMA';
    }

    public function __toString()
    {
        return "COMPARATIVA {$this->reference()} PERDIDO_ID:'{$this->lost_pet_id}' AVISTADO_ID:'{$this->seen_pet_id}' (puntaje {$this->score})";
    }
}
