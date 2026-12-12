<?php

namespace App\Models;

use App\Enums\SocialLeadCertainty;
use App\Enums\SocialLeadSignal;
use App\Enums\SocialLeadVerdict;
use App\Services\SocialLeads\SocialLeads;
use Database\Factories\SocialLeadFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * "Vale la pena revisar": a social network post that someone using the
 * browser extension suspects is about this case. Shown only to the case's
 * family and staff; every rule is in {@see SocialLeads}.
 *
 * @property int $id
 * @property int $pet_id
 * @property string $url
 * @property string $url_hash
 * @property string $platform
 * @property SocialLeadCertainty $certainty strongest certainty any report gave
 * @property array<int, string> $found_by {@see SocialLeadSignal} values across reports
 * @property ?float $photo_score best photo similarity across reports
 * @property int $reports_count
 * @property ?int $first_reported_by
 * @property ?SocialLeadVerdict $family_verdict
 * @property ?Carbon $verdict_at
 * @property ?Carbon $hidden_at
 * @property Carbon $created_at
 */
class SocialLead extends Model
{
    /** @use HasFactory<SocialLeadFactory> */
    use HasFactory;

    protected $fillable = [
        'pet_id',
        'url',
        'url_hash',
        'platform',
        'certainty',
        'found_by',
        'photo_score',
        'reports_count',
        'first_reported_by',
        'family_verdict',
        'verdict_by',
        'verdict_at',
        'hidden_at',
        'hidden_by',
    ];

    protected function casts(): array
    {
        return [
            'certainty' => SocialLeadCertainty::class,
            'found_by' => 'array',
            'photo_score' => 'float',
            'reports_count' => 'integer',
            'family_verdict' => SocialLeadVerdict::class,
            'verdict_at' => 'datetime',
            'hidden_at' => 'datetime',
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
     * @return HasMany<SocialLeadReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(SocialLeadReport::class);
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereNull('hidden_at');
    }

    /**
     * @return array<int, SocialLeadSignal>
     */
    public function signals(): array
    {
        return array_values(array_filter(array_map(
            fn (string $value): ?SocialLeadSignal => SocialLeadSignal::tryFrom($value),
            $this->found_by ?? [],
        )));
    }

    public function platformLabel(): string
    {
        return match ($this->platform) {
            'facebook' => 'Facebook',
            'instagram' => 'Instagram',
            default => ucfirst($this->platform),
        };
    }
}
