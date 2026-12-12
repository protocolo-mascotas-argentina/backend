<?php

namespace App\Models;

use App\Services\PhotoSimilarity\VectorCodec;
use App\Services\QuickSearch\ParsedQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One "Búsqueda rápida": what the user typed (personal data redacted), how the
 * parser read it, and the vectors needed to rank it again.
 *
 * Results are recomputed every time the page opens, so the stored `results`
 * are only the snapshot the admin screen shows. Reopening or refining a search
 * never runs the parser again, which is why it never touches the quota.
 *
 * @property int $id
 * @property int $user_id
 * @property ?string $free_allowance which free allowance paid for it (`extension`), null when the site allowance or the wallet did
 * @property string $query
 * @property string $query_hash
 * @property array<string, mixed>|null $parsed
 * @property bool $charged
 * @property bool $fallback
 * @property float|null $center_lat
 * @property float|null $center_lng
 * @property string|null $place_label
 * @property float|null $radius_km
 * @property string|null $query_vector
 * @property string|null $image_path
 * @property array<string, mixed>|null $image_attributes
 * @property string|null $image_vector
 * @property Carbon|null $image_purged_at
 * @property array<int, array{kind: string, post_id: int, pet_id: int, score: float}>|null $results
 * @property int $results_count
 * @property array<string, int>|null $feedback
 * @property int|null $latency_ms
 * @property string|null $error
 * @property Carbon $created_at
 * @property-read User $user
 */
class QuickSearch extends Model
{
    use HasFactory;

    public const DISK = 'media-private';

    protected $fillable = [
        'user_id',
        'free_allowance',
        'query',
        'query_hash',
        'parsed',
        'charged',
        'fallback',
        'center_lat',
        'center_lng',
        'place_label',
        'radius_km',
        'query_vector',
        'image_path',
        'image_attributes',
        'image_vector',
        'image_purged_at',
        'results',
        'results_count',
        'feedback',
        'latency_ms',
        'error',
    ];

    protected function casts(): array
    {
        return [
            'parsed' => 'array',
            'charged' => 'boolean',
            'fallback' => 'boolean',
            'center_lat' => 'float',
            'center_lng' => 'float',
            'radius_km' => 'float',
            'image_attributes' => 'array',
            'image_purged_at' => 'datetime',
            'results' => 'array',
            'results_count' => 'integer',
            'feedback' => 'array',
            'latency_ms' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Searches that ran the parser on the given day. The app clock is already
     * on Argentina time, so the day resets at local midnight.
     *
     * @param  Builder<QuickSearch>  $query
     * @return Builder<QuickSearch>
     */
    public function scopeChargedOn(Builder $query, Carbon $day): Builder
    {
        return $query->where('charged', true)
            ->whereBetween('created_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()]);
    }

    public static function directoryFor(int $id): string
    {
        return 'quick-searches/'.$id;
    }

    public function parsedQuery(): ParsedQuery
    {
        return ParsedQuery::fromArray($this->parsed ?? []);
    }

    public function hasImage(): bool
    {
        return $this->image_path !== null && $this->image_purged_at === null;
    }

    public function usedPhoto(): bool
    {
        return $this->image_path !== null;
    }

    /**
     * @return array<int, float>|null
     */
    public function queryVectorValues(): ?array
    {
        return $this->query_vector === null ? null : VectorCodec::decode($this->query_vector);
    }

    /**
     * @return array<int, float>|null
     */
    public function imageVectorValues(): ?array
    {
        return $this->image_vector === null ? null : VectorCodec::decode($this->image_vector);
    }

    /**
     * The verdict the user gave a result, 1 (useful) or -1 (not useful).
     */
    public function feedbackFor(string $resultKey): ?int
    {
        $value = $this->feedback[$resultKey] ?? null;

        return $value === null ? null : (int) $value;
    }
}
