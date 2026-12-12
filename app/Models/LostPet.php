<?php

namespace App\Models;

use App\Contracts\Heartbeatable;
use App\Contracts\PetPost;
use App\Contracts\WebSearchable;
use App\Enums\PetPostKind;
use App\Settings\MatchingSettings;
use App\Traits\AppearsOnReunionsWall;
use App\Traits\Bumpable;
use App\Traits\HasBackground;
use App\Traits\HasCoManagers;
use App\Traits\HasExchangeConsent;
use App\Traits\HasGatherings;
use App\Traits\HasHeartbeat;
use App\Traits\HasInstagramConsent;
use App\Traits\HasLinks;
use App\Traits\HasRenewalWindow;
use App\Traits\HasSearchWalksOptin;
use App\Traits\HasSeoContent;
use App\Traits\HasWebSearch;
use App\Traits\IsPetPost;
use App\Traits\Supportable;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Source;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $token
 * @property Carbon|null $contact_via_team_at
 * @property string $species
 * @property string $pet_name
 * @property string $gender
 * @property Carbon $lost_at
 * @property Carbon $reported_at
 * @property int $contact_id
 * @property int $location_id
 * @property string $additional_notes
 * @property int $petable_id
 * @property string $petable_type
 * @property int|null $user_id
 * @property string $status
 * @property Carbon|null $bumped_at
 * @property Carbon $reunited_at
 * @property int $heartbeats
 * @property Carbon|null $last_heartbeat_at
 * @property ?Carbon $published_at
 * @property-read ReunitedPet $reunitedPet
 * @property-read ?User $user
 * @property-read Contact $contact
 * @property-read Location $location
 * @property-read Collection|PetComparison[] $similars
 * @property-read ?Pet $petable  The pet this post is about; null on a post that has not been linked yet.
 *
 * @method static \Illuminate\Database\Eloquent\Builder|LostPet newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LostPet newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LostPet query()
 */
class LostPet extends Model implements Heartbeatable, PetPost, WebSearchable
{
    use AppearsOnReunionsWall;
    use Bumpable;
    use HasBackground;
    use HasCoManagers;
    use HasExchangeConsent;
    use HasFactory;
    use HasGatherings;
    use HasHeartbeat;
    use HasInstagramConsent;
    use HasLinks;
    use HasRenewalWindow;
    use HasSearchWalksOptin;
    use HasSeoContent;
    use HasWebSearch;
    use IsPetPost;
    use Supportable;

    protected $fillable = [
        'source',
        'token',
        'species',
        'pet_name',
        'gender',
        'lost_at',
        'reported_at',
        'contact_id',
        'location_id',
        'additional_notes',
        'seo_title',
        'seo_description',
        'seo_body',
        'seo_generated_at',
        'seo_edited_at',
        'storytelling',
        'reserved_details',
        'petable_id',
        'petable_type',
        'user_id',
        'status',
        'privacy_level',
        'inbox_choice',
        'inbox_status',
        'background_id',
        'expires_at',
        'expiry_reminder_sent_at',
        'search_reminder_sent_at',
        'onboarding_sent_at',
        'web_searched_at',
        'auto_renewed_at',
        'reward_optin',
        'reward_type',
        'reward_amount',
        'reward_text',
        'prayers_optin',
        'published_at',
        'supports_count',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'source' => Source::class,
        'contact_via_team_at' => 'datetime',
        'prayers_optin' => 'boolean',
        'reward_optin' => 'boolean',
        'reward_amount' => 'integer',
        'lost_at' => 'datetime:Y-m-d',
        'reported_at' => 'datetime:Y-m-d',
        'created_at' => 'datetime:Y-m-d',
        'reunited_at' => 'datetime:Y-m-d',
        'expires_at' => 'datetime:Y-m-d',
        'expiry_reminder_sent_at' => 'datetime',
        'search_reminder_sent_at' => 'datetime',
        'onboarding_sent_at' => 'datetime',
        'web_searched_at' => 'datetime',
        'auto_renewed_at' => 'datetime',
        'seo_generated_at' => 'datetime',
        'seo_edited_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    protected $appends = ['thumbnail_url'];

    public function kind(): PetPostKind
    {
        return PetPostKind::Lost;
    }

    public function similars(): HasMany
    {
        return $this->comparisons()->matchingAtLeast(app(MatchingSettings::class)->matchThreshold * 0.8)
            ->where('votes_balance', '>=', 0);
    }

    /**
     * Sightings of active seen posts that look like this pet, on the same
     * footing as {@see similars()}: plausible on structure and not voted down.
     *
     * @return HasMany<PetSightseeing, $this>
     */
    public function possibleSightings(): HasMany
    {
        return $this->hasMany(PetSightseeing::class, 'lost_pet_id')
            ->matchingAtLeast(app(MatchingSettings::class)->matchThreshold * 0.8)
            ->where('votes_balance', '>=', 0)
            ->whereHas('seenPet', fn ($query) => $query->where('status', PostStatus::ACTIVE->value));
    }

    /**
     * Whether the family offers a reward. The only part of the offer shown
     * publicly: the amount and the note stay with the team.
     */
    public function offersReward(): bool
    {
        return (bool) $this->reward_optin;
    }

    /**
     * Amount the family offers, formatted for the team. Never render publicly.
     */
    public function rewardDisplayAmount(): ?string
    {
        if (! $this->offersReward() || ! $this->reward_amount) {
            return null;
        }

        return '$'.number_format($this->reward_amount, 0, ',', '.');
    }

    /**
     * @return HasOne<SearchReport, $this>
     */
    public function searchReport(): HasOne
    {
        return $this->hasOne(SearchReport::class);
    }

    public function caseReviewRuns(): HasMany
    {
        return $this->hasMany(CaseReviewRun::class)->orderBy('number');
    }

    public function comparisons(): HasMany
    {
        return $this->hasMany(PetComparison::class, 'lost_pet_id')
            ->orderBy('score', 'desc')
            ->orderBy('distance', 'asc')
            ->orderBy('votes_balance', 'desc')
            ->orderBy('updated_at', 'desc');
    }

    public function quickSightseeings(): MorphMany
    {
        return $this->morphMany(QuickSightseeing::class, 'linked_post');
    }

    public function getPostTitle(): string
    {
        $petEmoji = $this->petable->getPetEmoji();
        $genderEmoji = $this->petable->getGenderEmoji();

        return "🔴{$petEmoji}{$genderEmoji} Buscamos a {$this->pet_name}";
    }

    public function getPostDescription(): string
    {
        $state = $this->location->state ?? '';

        return "[{$state}] Mascota buscada. Misión Mascota.";
    }

    public function getStory(): string
    {
        $petName = $this->pet_name;
        $petGender = $this->gender;
        $date = $this->lost_at;
        $fullAddress = $this->location->friendly_area;

        $dateReadable = $date->translatedFormat('l d F Y');
        $dateDiff = $date->diffForHumans();

        $story = '';

        $story .= "Soy {$petName}";

        if ($petGender === Gender::MALE->value) {
            $story .= ' (macho)';
        } else {
            $story .= ' (hembra)';
        }

        $story .= ' me perdí ';

        $story .= " el {$dateReadable} ($dateDiff) cerca de {$fullAddress}.";

        return strip_tags(trim($story));
    }

    public function shouldDisplayContactInfo(): bool
    {
        return ($this->status === PostStatus::ACTIVE->value) &&
               ($this->privacy_level == 1 ||
                $this->privacy_level == 2 && auth()->user()?->hasPosted() ||
                auth()->user()?->can('view pet'));
    }

    /**
     * Whether the post is published right now, as opposed to expired or closed.
     */
    public function isLive(): bool
    {
        return $this->status === PostStatus::ACTIVE->value
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function __toString()
    {
        return "EXTRAVIADO_ID='{$this->id}'";
    }
}
