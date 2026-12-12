<?php

namespace App\Models;

use App\Contracts\Heartbeatable;
use App\Contracts\PetPost;
use App\Contracts\WebSearchable;
use App\Enums\FinderRewardPreference;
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
use App\Utils\Enums\FoundPetCareFlag;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Source;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $token
 * @property Carbon|null $contact_via_team_at
 * @property string $species
 * @property string $pet_name
 * @property string $gender
 * @property Carbon $found_at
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
 * @property Carbon|null $adoption_flagged_at
 * @property Carbon|null $transit_flagged_at
 * @property string|null $transit_reason
 * @property int $heartbeats
 * @property Carbon|null $last_heartbeat_at
 * @property-read ReunitedPet $reunitedPet
 * @property-read ?User $user
 * @property-read Contact $contact
 * @property-read Location $location
 * @property-read Collection|PetComparison[] $similars
 * @property Source|null $source
 * @property-read ?Pet $petable  The pet this post is about; null on a post that has not been linked yet.
 *
 * @method static \Illuminate\Database\Eloquent\Builder|LostPet newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LostPet newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LostPet query()
 */
class FoundPet extends Model implements Heartbeatable, PetPost, WebSearchable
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
        'found_at',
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
        'auto_renewed_at',
        'reward_optin',
        'reward_type',
        'reward_amount',
        'supports_count',
        'adoption_flagged_at',
        'transit_flagged_at',
        'transit_reason',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'source' => Source::class,
        'contact_via_team_at' => 'datetime',
        'reward_optin' => 'boolean',
        'reward_type' => FinderRewardPreference::class,
        'reward_amount' => 'integer',
        'found_at' => 'datetime:Y-m-d',
        'reported_at' => 'datetime:Y-m-d',
        'created_at' => 'datetime:Y-m-d',
        'reunited_at' => 'datetime:Y-m-d',
        'expires_at' => 'datetime:Y-m-d',
        'expiry_reminder_sent_at' => 'datetime',
        'search_reminder_sent_at' => 'datetime',
        'onboarding_sent_at' => 'datetime',
        'auto_renewed_at' => 'datetime',
        'seo_generated_at' => 'datetime',
        'seo_edited_at' => 'datetime',
        'adoption_flagged_at' => 'datetime',
        'transit_flagged_at' => 'datetime',
    ];

    protected $appends = ['thumbnail_url'];

    public function kind(): PetPostKind
    {
        return PetPostKind::Found;
    }

    /**
     * The partner case this post publishes, when a partner pushed it.
     *
     * @return HasOne<ExchangeInboundCase, $this>
     */
    public function inboundCase(): HasOne
    {
        return $this->hasOne(ExchangeInboundCase::class);
    }

    public function isPartnerCase(): bool
    {
        return $this->source === Source::Partner;
    }

    public function similars(): HasMany
    {
        return $this->comparisons()->matchingAtLeast(app(MatchingSettings::class)->matchThreshold * 0.8)
            ->where('votes_balance', '>=', 0);
    }

    public function comparisons(): HasMany
    {
        return $this->hasMany(PetComparison::class, 'found_pet_id')
            ->orderBy('score', 'desc')
            ->orderBy('distance', 'asc')
            ->orderBy('votes_balance', 'desc')
            ->orderBy('updated_at', 'desc');
    }

    public function getPostTitle(): string
    {
        $petEmoji = $this->petable->getPetEmoji();
        $genderEmoji = $this->petable->getGenderEmoji();

        return "🟢{$petEmoji}{$genderEmoji} Se busca a su familia (FICHA N{$this->petable_id})";
    }

    public function getPostDescription(): string
    {
        $state = $this->location->state ?? '';

        return "[{$state}] Mascota en tránsito. Misión Mascota.";
    }

    public function getStory(): string
    {
        $petName = $this->pet_name;
        $petGender = $this->gender;
        $date = $this->found_at;
        $fullAddress = $this->location->friendly_area;

        $dateReadable = $date->translatedFormat('l d F Y');
        $dateDiff = $date->diffForHumans();

        $story = '';

        $story .= 'Soy';

        if ($petGender === 'M') {
            $story .= ' (macho)';
        } else {
            $story .= ' (hembra)';
        }

        $story .= ' me encontraron ';

        $story .= " el {$dateReadable} ($dateDiff) cerca de {$fullAddress}.";

        return strip_tags(trim($story));
    }

    /**
     * Whether the given care need is currently raised on this post.
     */
    /**
     * Amount the finder asks for, formatted for the team. Never render publicly.
     */
    public function rewardDisplayAmount(): ?string
    {
        if (! $this->reward_optin || ! $this->reward_amount) {
            return null;
        }

        return '$'.number_format($this->reward_amount, 0, ',', '.');
    }

    public function hasCareFlag(FoundPetCareFlag $flag): bool
    {
        return ! is_null($this->{$flag->timestampColumn()});
    }

    /**
     * Care needs the community should see, only while the post is still live.
     *
     * @return array<int, FoundPetCareFlag>
     */
    public function activeCareFlags(): array
    {
        if ($this->status !== PostStatus::ACTIVE->value) {
            return [];
        }

        return array_values(array_filter(
            FoundPetCareFlag::cases(),
            fn (FoundPetCareFlag $flag): bool => $this->hasCareFlag($flag)
        ));
    }

    /**
     * Public note attached to a raised flag, when it takes one.
     */
    public function careFlagReason(FoundPetCareFlag $flag): ?string
    {
        $column = $flag->reasonColumn();

        if ($column === null) {
            return null;
        }

        $reason = trim((string) $this->{$column});

        return $reason === '' ? null : $reason;
    }

    /**
     * Raise or lower a care need. Lowering also clears its note.
     */
    public function setCareFlag(FoundPetCareFlag $flag, bool $raised, ?string $reason = null): void
    {
        $this->{$flag->timestampColumn()} = $raised ? now() : null;

        $reasonColumn = $flag->reasonColumn();

        if ($reasonColumn !== null) {
            $trimmed = trim((string) $reason);
            $this->{$reasonColumn} = ($raised && $trimmed !== '') ? $trimmed : null;
        }

        $this->save();
    }

    public function __toString()
    {
        return "ENCONTRADO_ID='{$this->id}'";
    }
}
