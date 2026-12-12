<?php

namespace App\Models;

use App\Traits\HasPublicReference;
use App\Utils\Enums\CredentialExposure;
use App\Utils\Enums\CredentialPlan;
use App\Utils\Enums\CredentialStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $token
 * @property string $species
 * @property string $gender
 * @property string $pet_name
 * @property CredentialPlan $plan
 * @property CredentialExposure $exposure
 * @property CredentialStatus $status
 * @property bool $direct_access
 * @property int $version
 * @property int|null $user_id
 * @property string|null $microchip_id
 * @property string|null $microchip_provider
 * @property string|null $tattoo_code
 * @property string|null $health_book_number
 * @property Carbon|null $sterilized_at
 * @property Carbon|null $rabies_vaccinated_at
 * @property string|null $story
 * @property string|null $health_notes
 * @property string|null $personality_notes
 * @property string|null $additional_notes
 * @property string|null $internal_notes
 * @property array<int, string>|null $reminders_sent
 * @property Carbon|null $joined_at
 * @property Carbon|null $registered_at
 * @property Carbon|null $expires_at
 * @property-read Pet|null $petable
 * @property-read Contact $contact
 * @property-read Location $location
 * @property-read Background|null $background
 * @property-read User|null $user
 */
class PetCredential extends Model
{
    use HasFactory;
    use HasPublicReference;

    /**
     * Days after expiry where the card still renders, stamped "vencido", so a
     * family renewing late is never left without a document.
     */
    public const GRACE_DAYS = 30;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'token',
        'user_id',
        'plan',
        'exposure',
        'direct_access',
        'card_type',
        'status',
        'species',
        'gender',
        'pet_name',
        'joined_at',
        'registered_at',
        'expires_at',
        'contact_id',
        'location_id',
        'story',
        'acquisition_type',
        'additional_notes',
        'description',
        'health_notes',
        'personality_notes',
        'internal_notes',
        'reminders_sent',
        'microchip_id',
        'microchip_provider',
        'microchip_registered_at',
        'tattoo_code',
        'sterilized_at',
        'sterilized_by',
        'health_book_number',
        'rabies_vaccinated_at',
        'version',
        'petable_type',
        'petable_id',
        'privacy_level',
        'background_id',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'plan' => CredentialPlan::class,
        'exposure' => CredentialExposure::class,
        'status' => CredentialStatus::class,
        'direct_access' => 'boolean',
        'reminders_sent' => 'array',
        'joined_at' => 'datetime',
        'registered_at' => 'datetime',
        'expires_at' => 'datetime',
        'microchip_registered_at' => 'datetime',
        'sterilized_at' => 'date',
        'rabies_vaccinated_at' => 'date',
        'privacy_level' => 'integer',
        'contact_id' => 'integer',
        'location_id' => 'integer',
        'background_id' => 'integer',
        'petable_id' => 'integer',
        'version' => 'integer',
    ];

    /**
     * The relationships that should be touched on update.
     *
     * @var array<string>
     */
    protected $touches = ['contact', 'location', 'background'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }


    /**
     * @return HasMany<PetCredentialRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(PetCredentialRevision::class)->orderByDesc('version');
    }

    /**
     * @return HasMany<PetCredentialReveal, $this>
     */
    public function reveals(): HasMany
    {
        return $this->hasMany(PetCredentialReveal::class)->latest();
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function background(): BelongsTo
    {
        return $this->belongsTo(Background::class);
    }

    public function petable(): MorphTo
    {
        return $this->morphTo();
    }

    public function getThumbnailURL(): ?string
    {
        $eventId = $this->token;
        $thumbPath = 'public/uploads/'.$eventId.'/thumb.jpg';

        if (Storage::exists($thumbPath)) {
            $publicPath = str_replace('public/', '', $thumbPath);

            return asset('storage/'.$publicPath);
        }

        return $this->getPictureURL();
    }

    public function getPictureURL(): ?string
    {
        $eventId = $this->token;

        $directoryPath = 'public/uploads/'.$eventId;

        $files = Storage::files($directoryPath);

        $jpgFiles = array_filter($files, function ($file) {
            return strtolower(substr($file, -4)) === '.jpg';
        });

        if (! empty($jpgFiles)) {
            $firstJpgFile = reset($jpgFiles);

            $publicPath = str_replace('public/', '', $firstJpgFile);

            return asset('storage/'.$publicPath);
        }

        return null;
    }

    public function getPostTitle(): string
    {
        $petEmoji = $this->petable->getPetEmoji();
        $genderEmoji = $this->petable->getGenderEmoji();

        return "{$petEmoji}{$genderEmoji} IDM {$this->pet_name}";
    }

    public function getFormattedId(): string
    {
        return str_pad((string) $this->id, 8, '0', STR_PAD_LEFT);
    }

    public function shouldDisplayContactInfo(): bool
    {
        return $this->privacy_level == 1 ||
               $this->privacy_level == 2 && auth()->user() ||
               auth()->user()?->can('view pet');
    }

    public static function referencePrefix(): string
    {
        return 'IDM';
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeIssued(Builder $query): Builder
    {
        return $query->whereNotNull('registered_at');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeExpiringOn(Builder $query, CarbonInterface $date): Builder
    {
        return $query->whereDate('expires_at', $date->toDateString());
    }

    public function graceEndsAt(): ?CarbonInterface
    {
        return $this->expires_at?->copy()->addDays(self::GRACE_DAYS);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isInGrace(): bool
    {
        return $this->isExpired() && ! $this->graceEndsAt()?->isPast();
    }

    public function isValid(): bool
    {
        return $this->status !== CredentialStatus::Revoked && ! $this->isExpired();
    }

    /**
     * Whether the pet's identity may still be rendered: a revoked card never
     * shows it, and an expired one only during its grace window.
     */
    public function showsPetData(): bool
    {
        if ($this->status === CredentialStatus::Revoked) {
            return false;
        }

        return ! $this->isExpired() || $this->isInGrace();
    }

    /**
     * The state the card is actually in right now, regardless of what the
     * nightly command last wrote to the column.
     */
    public function effectiveStatus(): CredentialStatus
    {
        if ($this->status === CredentialStatus::Revoked) {
            return CredentialStatus::Revoked;
        }

        if (! $this->isExpired()) {
            return CredentialStatus::Active;
        }

        return $this->isInGrace() ? CredentialStatus::Grace : CredentialStatus::Expired;
    }

    /**
     * A renewal starting inside the grace window continues the old period so
     * nobody pays twice for the same days.
     */
    public function renewalStartsAt(): CarbonInterface
    {
        if ($this->expires_at !== null && $this->isInGrace()) {
            return $this->expires_at->copy();
        }

        return now();
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $this->user_id === $user->id;
    }

    /**
     * The card is a document, not a listing: strangers reach it through the
     * unguessable token unless the family opted into the printed number too.
     */
    public function publicUrl(): string
    {
        return route('pet.credential', ['petCredential' => $this->token]);
    }

    public function shortUrl(): ?string
    {
        return $this->direct_access
            ? route('pet.credential', ['petCredential' => $this->referenceCompact()])
            : null;
    }
}
