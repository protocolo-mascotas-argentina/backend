<?php

namespace App\Models;

use App\Enums\DashboardPersona;
use App\Enums\JourneyStepStatus;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * The journey of one case: which arc it walks (persona and species) and from
 * when its day offsets are counted. One row per pet.
 *
 * @property DashboardPersona $persona
 * @property Species $species
 * @property ?Carbon $anchor_at
 * @property ?Carbon $last_emailed_at
 */
class JourneyProgress extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * Laravel would pluralise this to `journey_progress`, which reads like a
     * singular table and collides with nothing useful.
     */
    protected $table = 'journey_progresses';

    protected $fillable = [
        'pet_id',
        'token',
        'persona',
        'species',
        'anchor_at',
        'last_emailed_at',
    ];

    protected function casts(): array
    {
        return [
            'persona' => DashboardPersona::class,
            'species' => Species::class,
            'anchor_at' => 'datetime',
            'last_emailed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (JourneyProgress $progress): void {
            if (empty($progress->token)) {
                $progress->token = Str::random(48);
            }
        });
    }

    /**
     * @return BelongsTo<Pet, $this>
     */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /**
     * @return HasMany<JourneyStepState, $this>
     */
    public function states(): HasMany
    {
        return $this->hasMany(JourneyStepState::class);
    }

    public function doneCount(): int
    {
        return $this->states->where('status', JourneyStepStatus::Done)->count();
    }

    /**
     * Skipped steps leave the denominator: a family that ruled a step out should
     * not be shown a bar it can never fill.
     */
    public function relevantCount(): int
    {
        return $this->states->where('status', '!=', JourneyStepStatus::Skipped)->count();
    }

    public function completionPercent(): int
    {
        $total = $this->relevantCount();

        if ($total === 0) {
            return 0;
        }

        return (int) round($this->doneCount() / $total * 100);
    }

    /**
     * Link mailed to the family: the signature is what lets them tick steps off
     * without an account.
     */
    public function signedUrl(): string
    {
        return URL::signedRoute('pet.journey.show', [
            'pet' => $this->pet_id,
            'token' => $this->token,
        ]);
    }
}
