<?php

namespace App\Models;

use App\Enums\PetFeatureRegion;
use App\Enums\PetFeatureSide;
use App\Enums\PetFeatureSource;
use App\Enums\PetFeatureStatus;
use App\Services\PetFeatures\PetFeatureSearch;
use Database\Factories\PetFeatureFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One seña particular of a pet: a short description of something that tells
 * this animal apart (an ear notch, a stain around one eye) that the structured
 * traits do not already say.
 *
 * Team-only. A distinctive feature is how a family checks that whoever has
 * their pet really has it, so these rows never reach a public page, the public
 * quick search, MEIDAM, the MCP or a PDF; PetFeaturePrivacyGuardTest keeps the
 * readers to a short list. Staff search them through {@see PetFeatureSearch}.
 *
 * @property int $id
 * @property int $pet_id
 * @property PetFeatureRegion $region
 * @property ?PetFeatureSide $side
 * @property string $text
 * @property PetFeatureSource $source
 * @property PetFeatureStatus $status
 * @property ?int $confidence
 * @property ?int $media_id
 * @property ?string $model
 * @property ?int $dimensions
 * @property ?string $vector
 * @property ?int $reviewed_by
 * @property ?Carbon $reviewed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Pet $pet
 * @property-read ?User $reviewer
 */
class PetFeature extends Model
{
    /** @use HasFactory<PetFeatureFactory> */
    use HasFactory;

    protected $fillable = [
        'pet_id',
        'region',
        'side',
        'text',
        'source',
        'status',
        'confidence',
        'media_id',
        'model',
        'dimensions',
        'vector',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $hidden = [
        'vector',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'region' => PetFeatureRegion::class,
            'side' => PetFeatureSide::class,
            'source' => PetFeatureSource::class,
            'status' => PetFeatureStatus::class,
            'confidence' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Pet, $this>
     */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Rows a search may match: everything but rejected ones.
     */
    public function scopeSearchable(Builder $query): void
    {
        $query->where('status', '!=', PetFeatureStatus::Rejected->value);
    }

    /**
     * The line the embedding is built from: region and side spelled out, so
     * "oreja caída" on the left and on the right do not read the same.
     */
    public function embeddingText(): string
    {
        return implode(', ', array_filter([
            mb_strtolower($this->region->label()),
            $this->side !== null ? 'lado '.$this->side->value : null,
            $this->text,
        ]));
    }
}
