<?php

namespace App\Models;

use App\Enums\ReputationLevel;
use App\Mail\WelcomeEmail;
use App\Services\Mail\OutboundMail;
use App\Traits\Supporter;
use App\Traits\Voter;
use App\Utils\Enums\PostStatus;
use BeyondCode\Comments\Comment;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Laravolt\Avatar\Facade as Avatar;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Traits\HasRoles;

/**
 * App\Models\User
 *
 * @property int $id
 * @property string $username
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $last_seen
 * @property int $free_lost_post_allowance
 * @property float|null $lat
 * @property float|null $lon
 * @property float|null $radius
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection|LostPet[] $lostPets
 * @property-read int|null $lost_pets_count
 * @property-read Collection|FoundPet[] $foundPets
 * @property-read int|null $found_pets_count
 * @property-read Collection|SeenPet[] $seenPets
 * @property-read int|null $seen_pets_count
 * @property-read Collection|FormSubmission[] $formSubmissions
 * @property-read int|null $form_submissions_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|User newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|User newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|User query()
 * @method static \Illuminate\Database\Eloquent\Builder|User whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereUsername($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereEmailVerifiedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User wherePassword($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereRememberToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereLastSeen($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereLat($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereLon($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereRadius($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereUpdatedAt($value)
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, HasPushSubscriptions, HasRoles, Notifiable, Supporter, Voter;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'username',
        'name',
        'email',
        'password',
        'google_id',
        'facebook_id',
        'avatar',
        'email_verified_at',
        'last_seen',
        'username_changed_at',
        'lat',
        'lon',
        'radius',
        'followup_email_sent_at',
        'banned_at',
        'ban_reason',
        'anonymized_at',
        'free_lost_post_allowance',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
        'phone',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'last_seen' => 'datetime',
        'username_changed_at' => 'datetime',
        'email_bounced_at' => 'datetime',
        'followup_email_sent_at' => 'datetime',
        'banned_at' => 'datetime',
        'anonymized_at' => 'datetime',
        'signup_completed_at' => 'datetime',
        'terms_accepted_at' => 'datetime',
        'local_network_invites_opted_out_at' => 'datetime',
        'free_lost_post_allowance' => 'integer',
        'reputation_level' => ReputationLevel::class,
        'reputation_level_at' => 'datetime',
        'reputation_score' => 'integer',
    ];

    /**
     * Verification links always go out in the branded WelcomeEmail, both at
     * sign-up and from the resend button, never the framework's VerifyEmail.
     * The user is waiting on it, so it jumps the bulk mail backlog.
     */
    public function sendEmailVerificationNotification(): void
    {
        OutboundMail::sendPriority(new WelcomeEmail($this), $this->email);
    }

    /**
     * @return HasOne<Profile, $this>
     */
    /**
     * The neighbour sign-up for the caminatas solidarias, when they joined without a case.
     *
     * @return HasOne<SearchWalkVolunteer, $this>
     */
    public function searchWalkVolunteer(): HasOne
    {
        return $this->hasOne(SearchWalkVolunteer::class);
    }

    /**
     * @return HasMany<CalcoAccessRequest, $this>
     */
    public function calcoAccessRequests(): HasMany
    {
        return $this->hasMany(CalcoAccessRequest::class);
    }

    /**
     * @return HasMany<CalcoVenue, $this>
     */
    public function calcoVenues(): HasMany
    {
        return $this->hasMany(CalcoVenue::class, 'registered_by');
    }

    /**
     * @return HasOne<CalcoDifusor, $this>
     */
    public function calcoDifusor(): HasOne
    {
        return $this->hasOne(CalcoDifusor::class);
    }

    /**
     * @return HasMany<CalcoPackage, $this>
     */
    public function calcoPackages(): HasMany
    {
        return $this->hasMany(CalcoPackage::class);
    }

    /**
     * @return HasMany<ReputationEvent, $this>
     */
    public function reputationEvents(): HasMany
    {
        return $this->hasMany(ReputationEvent::class);
    }

    /**
     * @return HasOne<ReputationPin, $this>
     */
    public function reputationPin(): HasOne
    {
        return $this->hasOne(ReputationPin::class);
    }

    /**
     * The level strangers see: a restricted account looks like any account
     * without history.
     */
    public function publicReputation(): ReputationLevel
    {
        $level = $this->reputation_level ?? ReputationLevel::Neutral;

        return $level->isPublic() ? $level : ReputationLevel::Neutral;
    }

    /**
     * @return HasOne<CalcoAccessBlock, $this>
     */
    public function calcoAccessBlock(): HasOne
    {
        return $this->hasOne(CalcoAccessBlock::class);
    }

    /**
     * What the account told us about itself on the "contanos sobre vos" wall.
     *
     * @return HasOne<UserIntake, $this>
     */
    public function intake(): HasOne
    {
        return $this->hasOne(UserIntake::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    /**
     * Newsletter consent records, one per segmented audience.
     *
     * @return HasMany<NewsletterSubscription, $this>
     */
    public function newsletterSubscriptions(): HasMany
    {
        return $this->hasMany(NewsletterSubscription::class);
    }

    /**
     * Per-type in-app notification opt-outs. A missing row means enabled.
     *
     * @return HasMany<NotificationPreference, $this>
     */
    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class);
    }

    /**
     * Read receipts for community-wide (general) notifications.
     *
     * @return HasMany<GeneralNotificationRead, $this>
     */
    public function generalNotificationReads(): HasMany
    {
        return $this->hasMany(GeneralNotificationRead::class);
    }

    /**
     * Get the user's lost pets.
     */
    /**
     * @return HasMany<PetCredential, $this>
     */
    public function petCredentials(): HasMany
    {
        return $this->hasMany(PetCredential::class);
    }

    public function lostPets(): ?HasMany
    {
        return $this->hasMany(LostPet::class);
    }

    /**
     * Get the user's found pets.
     */
    public function foundPets(): ?HasMany
    {
        return $this->hasMany(FoundPet::class);
    }

    /**
     * Get the user's seen pets.
     */
    public function seenPets(): ?HasMany
    {
        return $this->hasMany(SeenPet::class);
    }

    /**
     * Get the user's form submissions.
     */
    public function formSubmissions(): ?HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    /**
     * @return HasMany<QuickSightseeing, $this>
     */
    public function quickSightseeings(): HasMany
    {
        return $this->hasMany(QuickSightseeing::class);
    }

    public function commentsAuthored(): ?HasMany
    {
        return $this->hasMany(Comment::class, 'user_id');
    }

    public function activities()
    {
        return $this->morphMany(Activity::class, 'causer')->latest();
    }

    /**
     * Get the user's gatherings.
     *
     * @return BelongsToMany<Gathering, $this>
     */
    public function gatherings(): BelongsToMany
    {
        return $this->belongsToMany(Gathering::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Get the gatherings where user is admin.
     */
    /**
     * Get the user's roles as a string.
     */
    public function getRolesString(): ?string
    {
        return $this->getRoleNames()->first();
    }

    public function hasPosted(): bool
    {
        return $this->formSubmissions()->exists();
    }

    /**
     * Check if the user has at least one active lost, found, or seen pet post.
     */
    public function hasActivePetPost(): bool
    {
        $active = PostStatus::ACTIVE->value;

        return $this->lostPets()->where('status', $active)->exists()
            || $this->foundPets()->where('status', $active)->exists()
            || $this->seenPets()->where('status', $active)->exists();
    }

    /**
     * Check if the user has contributed to the community by reporting a found pet,
     * seen pet, or quick sightseeing. This makes them eligible for free contribution tier.
     */
    public function hasContributedToTheCommunity(): bool
    {
        // Check if user has any found pets
        if ($this->foundPets()->exists()) {
            return true;
        }

        // Check if user has any seen pets
        if ($this->seenPets()->exists()) {
            return true;
        }

        // Check if user has any quick sightseeings via form submissions
        if ($this->formSubmissions()
            ->whereHas('quickSightseeing')
            ->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Get the user's phone reports.
     */
    public function phoneReports(): HasMany
    {
        return $this->hasMany(PhoneReport::class);
    }

    /**
     * Get the user's ebook progress records.
     */
    public function ebookProgress(): HasMany
    {
        return $this->hasMany(UserEbookProgress::class);
    }

    /**
     * Get the user's authored ebooks.
     */
    public function authoredEbooks(): HasMany
    {
        return $this->hasMany(Ebook::class, 'author_id');
    }

    /**
     * Check if the user is online.
     */
    public function isOnline(): bool
    {
        if (is_null($this->last_seen)) {
            return false;
        }

        return $this->last_seen->diffInMinutes() <= 5;
    }

    /**
     * Resolve the best available avatar: uploaded profile picture, social login
     * picture, or a generated initials avatar as last resort.
     */
    public function avatarUrl(string $conversion = 'thumb'): string
    {
        $uploaded = $this->loadMissing('profile.media')->profile?->getFirstMediaUrl('avatar', $conversion);

        if (filled($uploaded)) {
            return $uploaded;
        }

        if (filled($this->avatar)) {
            return $this->avatar;
        }

        return $this->generatedAvatarUrl();
    }

    /**
     * Whether strangers may see this person's face and profile. Same rule as
     * the public profile page: no profile row counts as private.
     */
    public function hasPublicProfile(): bool
    {
        return (bool) $this->profile?->is_public;
    }

    /**
     * Whether the person has a picture of their own (uploaded or from their
     * social login) rather than a generated initials avatar.
     */
    public function hasOwnPicture(): bool
    {
        return filled($this->avatar) || (bool) $this->profile?->hasMedia('avatar');
    }

    /**
     * The avatar to show anyone other than its owner: the real picture only
     * when the profile is public, initials otherwise.
     */
    public function publicAvatarUrl(string $conversion = 'thumb'): string
    {
        return $this->hasPublicProfile()
            ? $this->avatarUrl($conversion)
            : $this->generatedAvatarUrl();
    }

    /**
     * Inline SVG data URI fallback. laravolt's raster (toBase64/GD) path is
     * incompatible with intervention/image v4's strict font alignment, so the
     * SVG output is used instead — it renders identically as an <img> source.
     */
    public function generatedAvatarUrl(): string
    {
        $name = $this->username ?: ($this->name ?: 'Invitado');

        return 'data:image/svg+xml;base64,'.base64_encode(Avatar::create($name)->toSvg());
    }

    public function isBanned(): bool
    {
        return ! is_null($this->banned_at);
    }

    public function isAnonymized(): bool
    {
        return ! is_null($this->anonymized_at);
    }

    /**
     * Whether the account went through the signup step (law reminder, who
     * they are, terms). Accounts older than the step were marked done.
     */
    public function hasCompletedSignup(): bool
    {
        return ! is_null($this->signup_completed_at);
    }

    public function __toString(): string
    {
        return "{$this->name} (ID {$this->id})";
    }
}
