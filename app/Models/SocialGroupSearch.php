<?php

namespace App\Models;

use App\Services\SocialGroups\SocialGroupSearchScope;
use App\Utils\Enums\SocialGroupSearchStatus;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One queued AI discovery run: the area asked for, who asked, and how it went.
 * Kept so operators can see a search that is still running, one that failed, and
 * what each run brought into the review queue.
 *
 * @property SocialGroupSearchStatus $status
 * @property ?Species $species
 * @property int $candidates_found
 */
class SocialGroupSearch extends Model
{
    use HasFactory;

    protected $fillable = [
        'state',
        'city',
        'neighborhood',
        'species',
        'instructions',
        'pet_id',
        'status',
        'candidates_found',
        'error',
        'triggered_by',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'species' => Species::class,
            'status' => SocialGroupSearchStatus::class,
            'candidates_found' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function scope(): SocialGroupSearchScope
    {
        return new SocialGroupSearchScope(
            $this->state,
            $this->city,
            $this->neighborhood,
            $this->species,
            $this->instructions,
        );
    }

    public function label(): string
    {
        return $this->scope()->label();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function triggerer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    /**
     * @return BelongsTo<Pet, $this>
     */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /**
     * @return HasMany<SocialGroupCandidate, $this>
     */
    public function candidates(): HasMany
    {
        return $this->hasMany(SocialGroupCandidate::class);
    }

    public function markRunning(): void
    {
        $this->update([
            'status' => SocialGroupSearchStatus::RUNNING,
            'started_at' => now(),
        ]);
    }

    public function markCompleted(int $candidatesFound): void
    {
        $this->update([
            'status' => SocialGroupSearchStatus::COMPLETED,
            'candidates_found' => $candidatesFound,
            'finished_at' => now(),
        ]);
    }

    public function markFailed(string $error): void
    {
        $this->update([
            'status' => SocialGroupSearchStatus::FAILED,
            'error' => mb_substr($error, 0, 2000),
            'finished_at' => now(),
        ]);
    }
}
