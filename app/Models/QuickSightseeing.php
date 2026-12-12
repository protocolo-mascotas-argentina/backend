<?php

namespace App\Models;

use App\Enums\SightingReview;
use App\Utils\Enums\SightseeingVisibility;
use Database\Factories\QuickSightseeingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @property int $id
 * @property Carbon|null $seen_at
 * @property string $description
 * @property float|null $gps_latitude
 * @property float|null $gps_longitude
 * @property float|null $gps_accuracy
 * @property string|null $manual_location
 * @property string $species
 * @property string $gender
 * @property SightseeingVisibility $visibility
 * @property int $form_submission_id
 * @property int|null $user_id
 * @property string|null $app_author_key The phone key that sent it from the app (mm-mobile), if it came from there.
 * @property string|null $app_case_id The phone case it is, beside app_author_key.
 * @property SightingReview|null $review_status Only app sightings go through the review window (AppSightingReview).
 * @property Carbon|null $reviewed_at
 * @property int|null $reviewed_by Null when approved by the window's end.
 * @property string|null $review_reason An AppReportReason, when rejected.
 * @property int|null $linked_post_id
 * @property string|null $linked_post_type
 * @property Carbon|null $scanned_at
 * @property bool $is_injured
 * @property bool $can_hold_soon
 * @property string|null $holder_name
 * @property string|null $holder_phone
 * @property Carbon|null $delay_reported_at
 * @property Carbon|null $linked_at
 * @property array|null $huellar_details
 * @property int|null $linked_by
 * @property-read FormSubmission $formSubmission
 * @property-read User|null $user
 * @property-read Model|null $linkedPost
 * @property-read User|null $linkedByUser
 */
class QuickSightseeing extends Model implements HasMedia
{
    /** @use HasFactory<QuickSightseeingFactory> */
    use HasFactory;

    use InteractsWithMedia;

    public const MANUAL_LOCATION_MAX_LENGTH = 50;

    protected $fillable = [
        'seen_at',
        'description',
        'gps_latitude',
        'gps_longitude',
        'gps_accuracy',
        'manual_location',
        'species',
        'gender',
        'is_injured',
        'can_hold_soon',
        'holder_name',
        'holder_phone',
        'visibility',
        'huellar_details',
        'form_submission_id',
        'user_id',
        'app_author_key',
        'app_case_id',
        'review_status',
        'linked_post_id',
        'linked_post_type',
        'linked_at',
        'linked_by',
    ];

    protected $casts = [
        'seen_at' => 'datetime',
        'linked_at' => 'datetime',
        'scanned_at' => 'datetime',
        'is_injured' => 'boolean',
        'can_hold_soon' => 'boolean',
        'delay_reported_at' => 'datetime',
        'gps_latitude' => 'decimal:8',
        'gps_longitude' => 'decimal:8',
        'gps_accuracy' => 'decimal:2',
        'visibility' => SightseeingVisibility::class,
        'review_status' => SightingReview::class,
        'reviewed_at' => 'datetime',
        'huellar_details' => 'array',
    ];

    /**
     * Get the form submission that created this quick sighting
     */
    public function formSubmission(): BelongsTo
    {
        return $this->belongsTo(FormSubmission::class);
    }

    /**
     * Get the user who reported this quick sighting
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the linked post (LostPet or FoundPet)
     */
    public function linkedPost(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the admin user who linked this sighting
     */
    public function linkedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'linked_by');
    }

    /**
     * Check if this quick sighting is linked to a post
     */
    public function isLinked(): bool
    {
        return ! is_null($this->linked_post_id) && ! is_null($this->linked_post_type);
    }

    /**
     * Still waiting for a moderator: only staff see it, and it can't be processed into a post yet.
     */
    public function isPendingReview(): bool
    {
        return $this->review_status === SightingReview::Pending;
    }

    /**
     * Get the moderator who approved or rejected it
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Processing copies the manual location into `locations.zone` (50 chars),
     * so a longer value makes ProcessQuickSightseeingJob fail.
     */
    /**
     * The sighter offered to hold the animal for a few minutes if its family
     * shows up, and that offer is still fresh.
     */
    public function offersToHoldNow(): bool
    {
        return $this->can_hold_soon && $this->created_at !== null && $this->created_at->gt(now()->subMinutes(30));
    }

    public function hasOversizedManualLocation(): bool
    {
        return mb_strlen((string) $this->manual_location) > self::MANUAL_LOCATION_MAX_LENGTH;
    }

    /**
     * Get the location as a human-readable string
     */
    public function getLocationString(): string
    {
        if ($this->manual_location) {
            return $this->manual_location;
        }

        if ($this->gps_latitude && $this->gps_longitude) {
            return "GPS: {$this->gps_latitude}, {$this->gps_longitude}";
        }

        return 'Sin ubicación';
    }

    /**
     * Get the primary photo URL
     */
    public function getPrimaryPhotoUrl(): ?string
    {
        $media = $this->getFirstMedia('photos');
        if ($media) {
            return $media->getUrl();
        }

        // Fallback to legacy storage
        $eventId = $this->formSubmission?->event_id;
        if (! $eventId) {
            return null;
        }
        $legacyPath = public_path("storage/uploads/{$eventId}");

        if (is_dir($legacyPath)) {
            $files = glob($legacyPath.'/*.{jpg,jpeg,png}', GLOB_BRACE);
            if (! empty($files)) {
                $filename = basename($files[0]);

                return asset("storage/uploads/{$eventId}/{$filename}");
            }
        }

        return null;
    }

    /**
     * Scope to filter sightseeings visible to the given user.
     *
     * @param  Builder<QuickSightseeing>  $query
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user?->can('manage posts')) {
            return $query;
        }

        if ($user) {
            return $query->whereIn('visibility', [
                SightseeingVisibility::Public->value,
                SightseeingVisibility::Auth->value,
            ]);
        }

        return $query->where('visibility', SightseeingVisibility::Public->value);
    }

    /**
     * Check if this sightseeing is visible to the given user.
     */
    public function isVisibleTo(?User $user): bool
    {
        return $this->visibility->isVisibleTo($user);
    }

    /**
     * Register media collections
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photos')
            ->useDisk('public');
    }
}
