<?php

namespace App\Models;

use App\Enums\PhotoSimilarityRunStatus;
use App\Jobs\ScorePostPhotoSimilarityJob;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * One execution of {@see ScorePostPhotoSimilarityJob} and how it ended, so
 * silent outcomes (no worker, no pairs, no photos, provider errors) are visible.
 *
 * @property string $post_type
 * @property int $post_id
 * @property int|null $pet_id
 * @property string $source
 * @property int|null $triggered_by_user_id
 * @property PhotoSimilarityRunStatus $status
 * @property int $pairs_total
 * @property int $pairs_scored
 * @property int $photos_embedded
 * @property array<int, array{kind: string, post_id: int, pet_id: int, score: float, seed_media_id: int, media_id: int}>|null $results
 * @property string|null $error
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property-read User|null $triggeredBy
 */
class PetPhotoSimilarityRun extends Model
{
    public const SOURCE_SUPPORT = 'support';

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_SWEEP = 'sweep';

    public const SOURCE_ENGINE = 'engine';

    public const SOURCE_FULL = 'full';

    protected $fillable = [
        'post_type',
        'post_id',
        'pet_id',
        'source',
        'triggered_by_user_id',
        'status',
        'pairs_total',
        'pairs_scored',
        'photos_embedded',
        'results',
        'error',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PhotoSimilarityRunStatus::class,
            'pairs_total' => 'integer',
            'pairs_scored' => 'integer',
            'photos_embedded' => 'integer',
            'results' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function post(): MorphTo
    {
        return $this->morphTo();
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by_user_id');
    }

    public static function queueFor(LostPet|FoundPet|SeenPet $post, string $source, ?User $user = null): self
    {
        return self::create([
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->getKey(),
            'pet_id' => $post->petable_id,
            'source' => $source,
            'triggered_by_user_id' => $user?->getKey(),
            'status' => PhotoSimilarityRunStatus::Queued,
        ]);
    }

    public function sourceLabel(): string
    {
        return match ($this->source) {
            self::SOURCE_MANUAL => 'Manual',
            self::SOURCE_SWEEP => 'Barrido diario',
            self::SOURCE_ENGINE => 'Motor de coincidencias',
            self::SOURCE_FULL => 'Búsqueda completa',
            default => 'Apoyo solidario',
        };
    }
}
