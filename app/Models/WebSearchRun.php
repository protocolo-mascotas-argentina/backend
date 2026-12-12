<?php

namespace App\Models;

use App\Contracts\WebSearchable;
use App\Enums\WebSearchIntent;
use App\Enums\WebSearchRunStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A single execution of the web search for one pet post (lost, found or seen).
 * Recorded so admins can monitor the scheduler's activity and failures.
 *
 * @property WebSearchRunStatus $status
 * @property int $candidates_found
 * @property string $source
 */
class WebSearchRun extends Model
{
    use HasFactory;

    protected $fillable = [
        'post_type',
        'post_id',
        'pet_id',
        'intent',
        'status',
        'source',
        'candidates_found',
        'error',
        'triggered_by',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'intent' => WebSearchIntent::class,
            'status' => WebSearchRunStatus::class,
            'candidates_found' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function post(): MorphTo
    {
        return $this->morphTo();
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    /**
     * @return MorphMany<AiUsage, $this>
     */
    public function aiUsages(): MorphMany
    {
        return $this->morphMany(AiUsage::class, 'subject');
    }

    /**
     * @return HasMany<WebSearchHit, $this>
     */
    public function hits(): HasMany
    {
        return $this->hasMany(WebSearchHit::class);
    }

    /**
     * @return HasMany<WebSearchImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(WebSearchImage::class);
    }

    /**
     * Group this run's hits by platform and account so reviewers can see, at a
     * glance, which Instagram accounts, Facebook groups and sites the search
     * surfaced. Requires the `hits` relation to be loaded.
     *
     * @return array<int, array{platform: string, count: int, accounts: array<int, array{account: string, count: int, url: string}>}>
     */
    public function platformSummary(): array
    {
        return $this->hits
            ->groupBy(fn (WebSearchHit $hit): string => $hit->platform ?: 'web')
            ->map(function ($hits, string $platform): array {
                $accounts = $hits
                    ->filter(fn (WebSearchHit $hit): bool => filled($hit->account))
                    ->groupBy('account')
                    ->map(fn ($group, string $account): array => [
                        'account' => $account,
                        'count' => $group->count(),
                        'url' => (string) $group->first()->url,
                    ])
                    ->sortByDesc('count')
                    ->values()
                    ->all();

                return [
                    'platform' => $platform,
                    'count' => $hits->count(),
                    'accounts' => $accounts,
                ];
            })
            ->sortByDesc('count')
            ->values()
            ->all();
    }

    public static function start(WebSearchable $post, WebSearchIntent $intent, string $source = 'scheduled', ?int $triggeredBy = null): self
    {
        return static::create([
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->getKey(),
            'pet_id' => $post->webSearchPet()?->id,
            'intent' => $intent,
            'status' => WebSearchRunStatus::Running,
            'source' => $source,
            'triggered_by' => $triggeredBy,
            'started_at' => now(),
        ]);
    }

    public function markCompleted(int $candidatesFound): void
    {
        $this->update([
            'status' => WebSearchRunStatus::Completed,
            'candidates_found' => $candidatesFound,
            'finished_at' => now(),
        ]);
    }

    public function markFailed(string $error): void
    {
        $this->update([
            'status' => WebSearchRunStatus::Failed,
            'error' => mb_substr($error, 0, 1000),
            'finished_at' => now(),
        ]);
    }
}
