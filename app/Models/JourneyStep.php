<?php

namespace App\Models;

use App\Enums\JourneyPhase;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One concrete action the platform asks a family (or a transit) to take, at a
 * given number of days into the case. The catalog is data so the team can tune
 * the copy and the timing without a deploy; `action_key` is the only part that
 * reaches into code, resolved through `config('journey.handlers')`.
 *
 * A step with no handler is informational and is ticked by hand.
 *
 * @property Species $species
 * @property JourneyPhase $phase
 * @property int $day_offset
 * @property int $position
 * @property bool $is_active
 * @property ?string $action_key
 * @property ?array<string, mixed> $action_config
 */
class JourneyStep extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'persona',
        'species',
        'phase',
        'position',
        'day_offset',
        'title',
        'body',
        'cta_label',
        'action_key',
        'action_config',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'species' => Species::class,
            'phase' => JourneyPhase::class,
            'position' => 'integer',
            'day_offset' => 'integer',
            'action_config' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<JourneyStepState, $this>
     */
    public function states(): HasMany
    {
        return $this->hasMany(JourneyStepState::class);
    }

    /**
     * Steps that apply to a case of this species: the ones written for it, plus
     * the ones that apply to any animal.
     *
     * @param  Builder<JourneyStep>  $query
     * @return Builder<JourneyStep>
     */
    public function scopeForSpecies(Builder $query, ?Species $species): Builder
    {
        if ($species === null || $species === Species::ANY) {
            return $query;
        }

        return $query->whereIn('species', [$species->value, Species::ANY->value]);
    }

    /**
     * @param  Builder<JourneyStep>  $query
     * @return Builder<JourneyStep>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<JourneyStep>  $query
     * @return Builder<JourneyStep>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('day_offset')->orderBy('position')->orderBy('id');
    }

    /**
     * One value from the step's handler configuration, e.g. the video a
     * "watch this" step points at.
     */
    public function actionConfig(string $key, mixed $default = null): mixed
    {
        return $this->action_config[$key] ?? $default;
    }

    public function speciesLabel(): string
    {
        return match ($this->species) {
            Species::DOG => 'Perros',
            Species::CAT => 'Gatos',
            default => 'Todas',
        };
    }
}
