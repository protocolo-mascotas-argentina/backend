<?php

namespace App\Models;

use App\Enums\PetPostAbility;
use App\Services\Exchange\ExchangeChangeRecorder;
use App\Traits\HasClassifiedMedia;
use App\Traits\HasPrivateAccessories;
use App\Traits\HasPublicReference;
use App\Utils\Enums\CoatPattern;
use App\Utils\Enums\EarType;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Source;
use App\Utils\Enums\Species;
use App\Utils\Enums\TailType;
use BeyondCode\Comments\Traits\HasComments;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Tags\HasTags;

/**
 * @property Source|null $source
 */
class Pet extends Model implements HasMedia
{
    use HasClassifiedMedia;
    use HasComments;
    use HasFactory;
    use HasPrivateAccessories;
    use HasPublicReference;
    use HasTags;
    use InteractsWithMedia;

    protected $fillable = [
        'source',
        'species',
        'name',
        'name_response',
        'size',
        'colors',
        'coat_color_1',
        'coat_color_2',
        'coat_color_3',
        'eyes_color',
        'coat_length',
        'description',
        'date_of_birth',
        'is_exact_dob',
        'breed',
        'gender',
        'tail_length',
        'tail_type',
        'tail_notes',
        'coat_pattern',
        'ear_type',
        'eyes_color_2',
        'weight_kg',
        'height_cm',
        'is_neutered',
        'collar',
        'collar_color',
        'collar_description',
        'idtag',
        'idtag_description',
        'is_pure_bred',
        'breed_id',
        'photo_invalid_at',
        'photo_invalid_reason',
        'huellar_details',
        'ai_attributes',
        'ai_attributes_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'source' => Source::class,
        'ai_attributes' => 'array',
        'ai_attributes_at' => 'datetime',
        'features_extracted_at' => 'datetime',
        'tail_type' => TailType::class,
        'coat_pattern' => CoatPattern::class,
        'ear_type' => EarType::class,
        'is_exact_dob' => 'boolean',
        'weight_kg' => 'decimal:2',
        'height_cm' => 'integer',
        'date_of_birth' => 'datetime:Y-m-d',
        'created_at' => 'datetime:Y-m-d',
        'is_pure_bred' => 'boolean',
        'verified_at' => 'datetime',
        'photo_invalid_at' => 'datetime',
        'huellar_details' => 'array',
    ];

    /**
     * A pet's traits are half of what partners receive, so editing them moves
     * its case in the MEIDAM-AR changes feed just like editing the post does.
     */
    protected static function booted(): void
    {
        static::saving(function (Pet $pet): void {
            if ($pet->isDirty('breed_id')) {
                $pet->breed_id = Breed::canonicalId($pet->breed_id);
            }
        });
        static::saved(fn (Pet $pet) => app(ExchangeChangeRecorder::class)->recordPet($pet));
        static::deleted(fn (Pet $pet) => app(ExchangeChangeRecorder::class)->recordPet($pet, deleted: true));
    }

    public function age(): ?int
    {
        if (is_null($this->date_of_birth)) {
            return null;
        }

        return (int) $this->date_of_birth->diffInYears();
    }

    public function credential(): MorphOne
    {
        return $this->morphOne(PetCredential::class, 'petable');
    }

    /**
     * @return MorphOne<LostPet, $this>
     */
    /**
     * @return MorphOne<LostPet, $this>
     */
    public function lostPet(): MorphOne
    {
        return $this->morphOne(LostPet::class, 'petable');
    }

    /**
     * @return MorphOne<FoundPet, $this>
     */
    public function foundPet(): MorphOne
    {
        return $this->morphOne(FoundPet::class, 'petable');
    }

    /**
     * @return MorphOne<SeenPet, $this>
     */
    public function seenPet(): MorphOne
    {
        return $this->morphOne(SeenPet::class, 'petable');
    }

    /**
     * Señas particulares. Team-only: read them only from the files listed in
     * PetFeaturePrivacyGuardTest.
     *
     * @return HasMany<PetFeature, $this>
     */
    public function identifyingMarks(): HasMany
    {
        return $this->hasMany(PetFeature::class);
    }

    /**
     * Times the case was sent to our Instagram account.
     *
     * @return HasMany<InstagramPost, $this>
     */
    public function instagramPosts(): HasMany
    {
        return $this->hasMany(InstagramPost::class);
    }

    /**
     * @return HasOne<JourneyProgress, $this>
     */
    public function journeyProgress(): HasOne
    {
        return $this->hasOne(JourneyProgress::class);
    }

    public function externalPost(): HasOne
    {
        return $this->hasOne(ExternalPost::class);
    }

    /**
     * The partner case behind a pet pushed through MEIDAM-AR Intercambio, or
     * null for every other pet.
     */
    public function partnerCase(): ?ExchangeInboundCase
    {
        if ($this->source !== Source::Partner) {
            return null;
        }

        return $this->foundPet?->inboundCase;
    }

    public function isExternal(): bool
    {
        return $this->source instanceof Source && $this->source->isExternal();
    }

    public function getPostModel(): ?Model
    {
        return $this->getCasePost();
    }

    /**
     * Same post as {@see getPostModel()}, typed to the three post models so
     * callers keep their type information.
     */
    public function getCasePost(): LostPet|FoundPet|SeenPet|null
    {
        return $this->lostPet ?? $this->foundPet ?? $this->seenPet;
    }

    /**
     * Whether this case can start (or join) a Red Local: an active lost or found
     * post. Sightings never seed a network.
     */
    public function canSeedLocalNetwork(): bool
    {
        $post = $this->lostPet ?? $this->foundPet;

        return $post !== null && $post->status === PostStatus::ACTIVE->value;
    }

    public function getRenewablePostModel(): LostPet|FoundPet|null
    {
        $post = $this->lostPet ?? $this->foundPet;

        return $post instanceof LostPet || $post instanceof FoundPet ? $post : null;
    }

    /**
     * Window the post would be renewed for, e.g. "30 días". Null when not renewable.
     */
    public function renewalWindowLabel(): ?string
    {
        return $this->getRenewablePostModel()?->renewalWindowLabel();
    }

    /**
     * Expiry date the post would get if renewed right now. Null when not renewable.
     */
    public function renewalExpiresAt(): ?Carbon
    {
        return $this->getRenewablePostModel()?->renewalExpiresAt();
    }

    /**
     * Whether this person may close the case by reporting the reunion: the
     * family that published it, or staff acting on their behalf. Cases that
     * already ended (reunited, adopted, deceased, desisted) are off limits.
     */
    public function canReportReunionBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $post = $this->getCasePost();

        if ($post === null) {
            return false;
        }

        $closedStatuses = [
            PostStatus::REUNITED->value,
            PostStatus::ADOPTED->value,
            PostStatus::DECEASED->value,
            PostStatus::DESISTED->value,
        ];

        if (in_array($post->status, $closedStatuses, true)) {
            return false;
        }

        return $user->can(PetPostAbility::Manage, $post)
            || $user->can('reposition post')
            || $user->can('system');
    }

    public function canSetPrimaryPhotoBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->can('set primary photo')) {
            return true;
        }

        $postModel = $this->getPostModel();

        return $postModel !== null && $user->can(PetPostAbility::Manage, $postModel);
    }

    public function getPetEmoji(): ?string
    {
        return match ($this->species) {
            Species::DOG->value => '🐶',
            Species::CAT->value => '🐱',
            default => null,
        };
    }

    public function getGenderText(): string
    {
        if ($this->gender === Gender::MALE->value) {
            return 'macho';
        }

        if ($this->gender === Gender::FEMALE->value) {
            return 'hembra';
        }

        if ($this->gender === Gender::UNDETERMINED->value) {
            return 'sexo no determinado';
        }

        return '';
    }

    public function getGenderEmoji(): string
    {
        if ($this->gender === Gender::MALE->value) {
            return '♂️';
        }

        if ($this->gender === Gender::FEMALE->value) {
            return '♀️';
        }

        if ($this->gender === Gender::UNDETERMINED->value) {
            return '❔';
        }

        return '';
    }

    public function getCoatColorsCount(): int
    {
        $count = 0;
        if (! is_null($this->coat_color_1)) {
            $count++;
        }
        if (! is_null($this->coat_color_2)) {
            $count++;
        }
        if (! is_null($this->coat_color_3)) {
            $count++;
        }

        return $count;
    }

    public function scopeOffspring(Builder $query): void
    {
        $oneYearAgo = Carbon::now()->subYear();
        $query->where('date_of_birth', '>=', $oneYearAgo);
    }

    public function scopeAdult(Builder $query): void
    {
        $twoYearsAgo = Carbon::now()->subYears(2);
        $sevenYearsAgo = Carbon::now()->subYears(7);
        $query->where('date_of_birth', '<', $twoYearsAgo)
            ->where('date_of_birth', '>=', $sevenYearsAgo);
    }

    public function getFormattedCoatColorsAttribute()
    {
        $colorLabels = config('biz.color_labels');

        $colors = collect([
            $colorLabels[strtoupper($this->coat_color_1)] ?? null,
            $colorLabels[strtoupper($this->coat_color_2)] ?? null,
            $colorLabels[strtoupper($this->coat_color_3)] ?? null,
        ])->filter()->unique()->values()->implode(', ');

        return $colors ?: 'Desconocido';
    }

    public function displayColors(): ?string
    {
        if ($this->formatted_coat_colors !== 'Desconocido') {
            return $this->formatted_coat_colors;
        }

        return $this->colors ?: null;
    }

    public function scopeSenior(Builder $query): void
    {
        $eightYearsAgo = Carbon::now()->subYears(8);
        $query->where('date_of_birth', '<=', $eightYearsAgo);
    }

    public function hasInvalidPhoto(): bool
    {
        return ! is_null($this->photo_invalid_at);
    }

    public function getPhotoInvalidReason(): ?string
    {
        return $this->photo_invalid_reason;
    }

    public function markPhotoAsInvalid(string $reason): void
    {
        $this->photo_invalid_at = now();
        $this->photo_invalid_reason = $reason;
        $this->save();
    }

    public function clearInvalidPhoto(): void
    {
        $this->photo_invalid_at = null;
        $this->photo_invalid_reason = null;
        $this->save();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photos');
        $this->addMediaCollection('posters');
        $this->addMediaCollection('poster_stories');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this
            ->addMediaConversion('thumb')
            ->fit(Fit::Crop, 300, 300)
            ->quality(80)
            ->sharpen(10)
            ->nonQueued()
            ->performOnCollections('photos', 'posters');

        $this
            ->addMediaConversion('optimized')
            ->fit(Fit::Contain, 1200, 1200)
            ->quality(85)
            ->nonQueued()
            ->performOnCollections('photos');
    }

    public static function referencePrefix(): string
    {
        return 'MMN';
    }

    public function __toString()
    {
        return "{$this->name} ({$this->reference()})";
    }
}
