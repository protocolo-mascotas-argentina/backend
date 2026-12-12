<?php

namespace App\Services\Reporting;

use App\Enums\PetPostKind;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetPostTombstone;
use App\Models\SeenPet;
use App\Utils\Enums\PostStatus;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Counts MMNs per province, from the location of each pet's case post.
 *
 * A pet is counted once: when it carries more than one post, the lost post wins over the
 * found one, and the found one over the sighting, mirroring Pet::getCasePost().
 *
 * @phpstan-type Figures array{total: int, active: int, reunited: int, other: int, first_reported_at: ?CarbonImmutable, latest_reported_at: ?CarbonImmutable}
 * @phpstan-type ProvinceRow array{province: ?string, key: string, total: int, active: int, reunited: int, other: int, first_reported_at: ?CarbonImmutable, latest_reported_at: ?CarbonImmutable, by_type: array<string, Figures>}
 */
class ProvinceSummaryService
{
    /**
     * Stands in for posts whose location has no province, so they can be drilled into too.
     */
    public const UNKNOWN_PROVINCE = 'sin-provincia';

    /**
     * @var array<string, string>
     */
    public const TYPES = [
        'all' => 'Todos',
        'lost' => 'Perdidos',
        'found' => 'Encontrados',
        'seen' => 'Avistados',
    ];

    /**
     * One row per province with its subtotal, broken down by post type (lost, found, seen).
     *
     * @return Collection<int, ProvinceRow>
     */
    public function summary(string $type = 'all'): Collection
    {
        $typeOrder = array_keys(self::TYPES);

        return $this->casePosts($type)
            ->select('province', 'post_type')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as active', [PostStatus::ACTIVE->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as reunited', [PostStatus::REUNITED->value])
            ->selectRaw('MIN(reported_at) as first_reported_at')
            ->selectRaw('MAX(reported_at) as latest_reported_at')
            ->groupBy('province', 'post_type')
            ->get()
            ->groupBy(fn (object $row): string => is_string($row->province) ? $row->province : self::UNKNOWN_PROVINCE)
            ->map(function (Collection $rows, string $key) use ($typeOrder): array {
                $byType = $rows
                    ->sortBy(fn (object $row): int|false => array_search($row->post_type, $typeOrder, true))
                    ->mapWithKeys(fn (object $row): array => [(string) $row->post_type => $this->figures($row)]);

                return [
                    'province' => $key === self::UNKNOWN_PROVINCE ? null : $key,
                    'key' => $key,
                    ...$this->combine($byType),
                    'by_type' => $byType->all(),
                ];
            })
            ->sortBy([['total', 'desc'], ['province', 'asc']])
            ->values();
    }

    /**
     * Adds up the per-province rows into the country-wide figures, overall and per post type.
     *
     * @param  Collection<int, ProvinceRow>  $summary
     * @return array{provinces: int, total: int, active: int, reunited: int, other: int, first_reported_at: ?CarbonImmutable, latest_reported_at: ?CarbonImmutable, by_type: array<string, Figures>}
     */
    public function totals(Collection $summary): array
    {
        $byType = collect(array_keys(self::TYPES))
            ->reject(fn (string $type): bool => $type === 'all')
            ->mapWithKeys(fn (string $type): array => [$type => $summary->pluck("by_type.{$type}")->filter()])
            ->filter(fn (Collection $figures): bool => $figures->isNotEmpty())
            ->map(fn (Collection $figures): array => $this->combine($figures));

        return [
            'provinces' => $summary->whereNotNull('province')->count(),
            ...$this->combine($summary),
            'by_type' => $byType->all(),
        ];
    }

    /**
     * The MMNs of one province, newest first.
     *
     * @return LengthAwarePaginator<int, object>
     */
    public function pets(string $provinceKey, string $type = 'all', int $perPage = 100): LengthAwarePaginator
    {
        $query = $this->casePosts($type);

        if ($provinceKey === self::UNKNOWN_PROVINCE) {
            $query->whereNull('province');
        } else {
            $query->where('province', $provinceKey);
        }

        $paginator = $query
            ->orderByDesc('reported_at')
            ->orderByDesc('pet_id')
            ->paginate($perPage)
            ->withQueryString();

        $paginator->getCollection()->transform(function (object $row): object {
            $status = PostStatus::tryFrom((string) $row->status);

            $row->reference = Pet::referencePrefix().' '.$row->pet_id;
            $row->type_label = self::TYPES[$row->post_type] ?? $row->post_type;
            $row->status_label = $status?->label() ?? 'Sin estado';
            $row->status_badge = $status?->badgeClass() ?? 'dui-badge-ghost';
            $row->reported_at = $row->reported_at ? CarbonImmutable::parse($row->reported_at) : null;

            return $row;
        });

        return $paginator;
    }

    /**
     * @return Figures
     */
    private function figures(object $row): array
    {
        return [
            'total' => (int) $row->total,
            'active' => (int) $row->active,
            'reunited' => (int) $row->reunited,
            'other' => (int) $row->total - (int) $row->active - (int) $row->reunited,
            'first_reported_at' => $row->first_reported_at ? CarbonImmutable::parse($row->first_reported_at) : null,
            'latest_reported_at' => $row->latest_reported_at ? CarbonImmutable::parse($row->latest_reported_at) : null,
        ];
    }

    /**
     * @template TFigures of Figures
     *
     * @param  Collection<array-key, TFigures>  $figures
     * @return Figures
     */
    private function combine(Collection $figures): array
    {
        return [
            'total' => (int) $figures->sum('total'),
            'active' => (int) $figures->sum('active'),
            'reunited' => (int) $figures->sum('reunited'),
            'other' => (int) $figures->sum('other'),
            'first_reported_at' => $figures->pluck('first_reported_at')->filter()->min(),
            'latest_reported_at' => $figures->pluck('latest_reported_at')->filter()->max(),
        ];
    }

    private function casePosts(string $type): Builder
    {
        $parts = match ($type) {
            'lost' => [$this->postQuery(LostPet::class, 'lost')],
            'found' => [$this->postQuery(FoundPet::class, 'found')],
            'seen' => [$this->postQuery(SeenPet::class, 'seen'), $this->tombstoneQuery(PetPostKind::Seen)],
            default => [
                $this->postQuery(LostPet::class, 'lost'),
                $this->postQuery(FoundPet::class, 'found', [LostPet::class]),
                $this->postQuery(SeenPet::class, 'seen', [LostPet::class, FoundPet::class]),
                $this->tombstoneQuery(PetPostKind::Seen),
            ],
        };

        $union = array_shift($parts);

        foreach ($parts as $part) {
            $union->unionAll($part);
        }

        return DB::query()->fromSub($union, 'case_posts');
    }

    /**
     * Pruned posts still count: their tombstones keep province, city, status and
     * dates. Pets with another post are never pruned, so nothing outranks them.
     */
    private function tombstoneQuery(PetPostKind $kind): Builder
    {
        return PetPostTombstone::query()->toBase()
            ->where('kind', $kind->value)
            ->selectRaw(
                "pet_id, NULL as pet_name, status, city, ? as post_type, COALESCE(reported_at, post_created_at) as reported_at, NULLIF(TRIM(province), '') as province",
                [$kind->value],
            );
    }

    /**
     * @param  class-string<LostPet|FoundPet|SeenPet>  $model
     * @param  array<int, class-string<LostPet|FoundPet|SeenPet>>  $outrankedBy  post types that take precedence for the same pet
     */
    private function postQuery(string $model, string $type, array $outrankedBy = []): Builder
    {
        $table = (new $model)->getTable();

        $query = $model::query()->toBase()
            ->join('pets', 'pets.id', '=', "{$table}.petable_id")
            ->leftJoin('locations', 'locations.id', '=', "{$table}.location_id")
            ->where("{$table}.petable_type", Pet::class)
            ->select([
                "{$table}.petable_id as pet_id",
                'pets.name as pet_name',
                "{$table}.status",
                'locations.city',
            ])
            ->selectRaw('? as post_type', [$type])
            ->selectRaw("COALESCE({$table}.reported_at, {$table}.created_at) as reported_at")
            ->selectRaw("NULLIF(TRIM(locations.state), '') as province");

        foreach ($outrankedBy as $higher) {
            $higherTable = (new $higher)->getTable();

            $query->whereNotExists(fn (Builder $exists) => $exists
                ->selectRaw('1')
                ->from($higherTable)
                ->whereColumn("{$higherTable}.petable_id", "{$table}.petable_id")
                ->where("{$higherTable}.petable_type", Pet::class));
        }

        return $query;
    }
}
