<?php

namespace App\Models;

use App\Enums\PetPostKind;
use App\Enums\PhotoLookupStatus;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * One "buscar por foto" search: the photos a user uploaded, what they told us
 * about the animal, and the posts whose photos looked alike.
 *
 * Results are a snapshot taken when the search ran, stored as references
 * (kind, post id, pet id, score) so a post closed later drops out of the page
 * instead of being shown stale. The uploaded images stay on the private disk
 * for `biz.photo_lookup.retention_days`, so they can seed a report.
 *
 * @property int $id
 * @property int $user_id
 * @property ?string $free_allowance which free allowance paid for it (`extension`), null when the site allowance or the wallet did
 * @property Species $species
 * @property Gender $gender
 * @property string|null $description
 * @property string|null $source_url
 * @property PhotoLookupStatus $status
 * @property array<int, string> $images
 * @property array<int, array{kind: string, post_id: int, pet_id: int, score: float}>|null $results
 * @property int $results_count
 * @property int $images_embedded
 * @property string|null $error
 * @property Carbon|null $completed_at
 * @property Carbon|null $images_purged_at
 * @property Carbon|null $notified_at
 * @property Carbon $created_at
 * @property-read User $user
 */
class PhotoLookup extends Model
{
    use HasFactory;

    public const DISK = 'media-private';

    protected $fillable = [
        'user_id',
        'free_allowance',
        'species',
        'gender',
        'description',
        'source_url',
        'status',
        'images',
        'results',
        'results_count',
        'images_embedded',
        'error',
        'completed_at',
        'images_purged_at',
        'notified_at',
    ];

    protected function casts(): array
    {
        return [
            'species' => Species::class,
            'gender' => Gender::class,
            'status' => PhotoLookupStatus::class,
            'images' => 'array',
            'results' => 'array',
            'results_count' => 'integer',
            'images_embedded' => 'integer',
            'completed_at' => 'datetime',
            'images_purged_at' => 'datetime',
            'notified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Searches that used up part of the monthly allowance in the given month.
     */
    public function scopeCountedInMonth(Builder $query, Carbon $month): Builder
    {
        return $query->where('status', PhotoLookupStatus::Completed->value)
            ->whereBetween('completed_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()]);
    }

    public function scopeFewResults(Builder $query): Builder
    {
        return $query->where('status', PhotoLookupStatus::Completed->value)
            ->where('results_count', '<', self::fewResultsThreshold());
    }

    public static function fewResultsThreshold(): int
    {
        return max(1, (int) config('biz.photo_lookup.few_results', 3));
    }

    public static function directoryFor(int $id): string
    {
        return 'photo-lookups/'.$id;
    }

    public function hasFewResults(): bool
    {
        return $this->status === PhotoLookupStatus::Completed && $this->results_count < self::fewResultsThreshold();
    }

    /**
     * The page the photo came from, shortened for display, or null when there
     * is none (or it is not a web link, so it never becomes a script href).
     */
    public function sourceLink(): ?string
    {
        $url = (string) $this->source_url;
        $parts = parse_url($url);

        if ($url === '' || $parts === false || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host'])) {
            return null;
        }

        $text = preg_replace('/^www\./', '', strtolower($parts['host'])).($parts['path'] ?? '');
        $text = rtrim($text, '/');

        return Str::limit($text, 60);
    }

    public function hasImages(): bool
    {
        return $this->images_purged_at === null && $this->images !== [];
    }

    /**
     * The matched posts still active, in score order. Posts closed or deleted
     * since the search ran are left out.
     *
     * @return Collection<int, array{post: LostPet|FoundPet|SeenPet, kind: PetPostKind, score: float}>
     */
    public function resolvedResults(): Collection
    {
        $references = collect($this->results ?? []);

        $posts = $references
            ->groupBy('kind')
            ->flatMap(function (Collection $group, string $kind): Collection {
                $postKind = PetPostKind::tryFrom($kind);

                if ($postKind === null) {
                    return collect();
                }

                return $postKind->modelClass()::query()
                    ->whereIn('id', $group->pluck('post_id'))
                    ->where('status', PostStatus::ACTIVE->value)
                    ->with(['petable.media', 'location'])
                    ->get()
                    ->mapWithKeys(fn (Model $post): array => [$kind.':'.$post->getKey() => $post]);
            });

        return $references
            ->map(function (array $reference) use ($posts): ?array {
                $post = $posts->get($reference['kind'].':'.$reference['post_id']);

                if (! $post instanceof LostPet && ! $post instanceof FoundPet && ! $post instanceof SeenPet) {
                    return null;
                }

                return [
                    'post' => $post,
                    'kind' => PetPostKind::from($reference['kind']),
                    'score' => (float) $reference['score'],
                ];
            })
            ->filter()
            ->values();
    }
}
