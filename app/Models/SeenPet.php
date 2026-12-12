<?php

namespace App\Models;

use App\Contracts\PetPost;
use App\Contracts\WebSearchable;
use App\Enums\FinderRewardPreference;
use App\Enums\PetPostKind;
use App\Settings\MatchingSettings;
use App\Traits\Bumpable;
use App\Traits\HasBackground;
use App\Traits\HasExchangeConsent;
use App\Traits\HasInstagramConsent;
use App\Traits\HasLinks;
use App\Traits\HasSeoContent;
use App\Traits\HasWebSearch;
use App\Traits\IsPetPost;
use App\Traits\Supportable;
use App\Utils\Enums\Gender;
use App\Utils\Enums\Source;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $token
 * @property Carbon|null $contact_via_team_at
 * @property string $species
 * @property string $pet_name
 * @property string $gender
 * @property Carbon $seen_at
 * @property Carbon $reported_at
 * @property int $contact_id
 * @property int $location_id
 * @property string $additional_notes
 * @property int $petable_id
 * @property string $petable_type
 * @property int|null $user_id
 * @property string $status
 * @property Carbon $reunited_at
 * @property Carbon|null $bumped_at
 * @property-read ReunitedPet $reunitedPet
 * @property-read User $user
 * @property-read Contact $contact
 * @property-read Location $location
 * @property-read Collection|PetComparison[] $similars
 * @property-read ?Pet $petable  The pet this post is about; null on a post that has not been linked yet.
 *
 * @method static \Illuminate\Database\Eloquent\Builder|LostPet newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LostPet newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LostPet query()
 */
class SeenPet extends Model implements PetPost, WebSearchable
{
    use Bumpable;
    use HasBackground;
    use HasExchangeConsent;
    use HasFactory;
    use HasInstagramConsent;
    use HasLinks;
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
        'seen_at',
        'reported_at',
        'contact_id',
        'location_id',
        'additional_notes',
        'seo_title',
        'seo_description',
        'seo_body',
        'seo_generated_at',
        'seo_edited_at',
        'petable_id',
        'petable_type',
        'user_id',
        'status',
        'privacy_level',
        'inbox_choice',
        'inbox_status',
        'background_id',
        'reward_optin',
        'reward_type',
        'reward_amount',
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
        'reward_optin' => 'boolean',
        'reward_type' => FinderRewardPreference::class,
        'reward_amount' => 'integer',
        'seen_at' => 'datetime:Y-m-d',
        'reported_at' => 'datetime:Y-m-d',
        'created_at' => 'datetime:Y-m-d',
        'reunited_at' => 'datetime:Y-m-d',
        'seo_generated_at' => 'datetime',
        'seo_edited_at' => 'datetime',
    ];

    protected $appends = ['thumbnail_url'];

    public function kind(): PetPostKind
    {
        return PetPostKind::Seen;
    }

    public function sightseeings(): HasMany
    {
        return $this->comparisons()->matchingAtLeast(app(MatchingSettings::class)->matchThreshold * 0.8)
            ->where('votes_balance', '>=', 0);
    }

    public function comparisons(): HasMany
    {
        return $this->hasMany(PetSightseeing::class, 'seen_pet_id')
            ->orderBy('score', 'desc')
            ->orderBy('distance', 'asc')
            ->orderBy('votes_balance', 'desc')
            ->orderBy('updated_at', 'desc');
    }

    public function getPostTitle(): string
    {
        $dateFormatted = $this->seen_at->translatedFormat('l d F Y');
        $petEmoji = $this->petable->getPetEmoji();
        $genderEmoji = $this->petable->getGenderEmoji();

        return "🔵{$petEmoji}{$genderEmoji} Avistaje del {$dateFormatted} (FICHA N{$this->petable_id})";
    }

    public function getPostDescription(): string
    {
        $state = $this->location->state ?? '';

        return "[{$state}] Mascota avistada no retenida. Misión Mascota.";
    }

    public function getStory(): string
    {
        $petName = $this->pet_name;
        $petGender = $this->gender;
        $date = $this->seen_at;
        $fullAddress = $this->location->friendly_address;

        $dateReadable = $date->translatedFormat('l d F Y');
        $dateDiff = $date->diffForHumans();

        $story = '';

        $story .= 'Soy';

        if ($petGender === Gender::MALE->value) {
            $story .= ' (macho)';
        }
        if ($petGender === Gender::FEMALE->value) {
            $story .= ' (hembra)';
        }
        if ($petGender === Gender::UNDETERMINED->value) {
            $story .= ' (sexo indeterminado)';
        }

        $story .= ' me vieron ';

        $story .= " el {$dateReadable} ($dateDiff) cerca de {$fullAddress}.";

        return strip_tags(trim($story));
    }

    public function __toString()
    {
        return "AVISTADO_ID='{$this->id}'";
    }
}
