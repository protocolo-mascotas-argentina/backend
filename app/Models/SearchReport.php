<?php

namespace App\Models;

use App\Utils\Enums\PostStatus;
use Database\Factories\SearchReportFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * "Estado de tu búsqueda": the owner of a lost post replays how the
 * engine has crossed their case so far, with the same animation as the
 * showcases on /como-funciona (see ShowcaseBuilder).
 *
 * Unlike a MatchingShowcase nobody curates it: the owner asks for a rebuild,
 * a job builds it, and the next one can be asked for once the cooldown
 * (biz.search_report.cooldown_days) has passed. Once built, signed-in members
 * may replay it too, as an example of how a search goes (the latest ones are
 * offered on the landing), without the links to each comparison.
 *
 * @property int $id
 * @property int $lost_pet_id
 * @property array<string, mixed>|null $snapshot
 * @property Carbon|null $requested_at
 * @property Carbon|null $built_at
 * @property string|null $build_error
 * @property int|null $requested_by_user_id
 * @property-read LostPet $lostPet
 */
class SearchReport extends Model
{
    /** @use HasFactory<SearchReportFactory> */
    use HasFactory;

    protected $fillable = [
        'lost_pet_id',
        'snapshot',
        'requested_at',
        'built_at',
        'build_error',
        'requested_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'requested_at' => 'datetime',
            'built_at' => 'datetime',
        ];
    }

    public function lostPet(): BelongsTo
    {
        return $this->belongsTo(LostPet::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    /**
     * Reports that can be replayed to other members: built, for a lost post
     * that is still up.
     *
     * @param  Builder<SearchReport>  $query
     */
    public function scopeReplayable(Builder $query): void
    {
        $query->whereNotNull('snapshot')
            ->whereNotNull('built_at')
            ->whereHas('lostPet');
    }

    public function isBuilding(): bool
    {
        return $this->requested_at !== null
            && ($this->built_at === null || $this->built_at->lt($this->requested_at));
    }

    /**
     * When the owner may ask for the next rebuild; null when they may now.
     */
    public function nextRequestAt(): ?Carbon
    {
        if ($this->requested_at === null) {
            return null;
        }

        $next = $this->requested_at->copy()->addDays((int) config('biz.search_report.cooldown_days'));

        return $next->isFuture() ? $next : null;
    }

    public function canBeRequested(): bool
    {
        return $this->nextRequestAt() === null;
    }

    /**
     * The snapshot ready for the animation; whether the search goes on is read
     * live from the post. The owner keeps the links to each comparison; other
     * members replay it without them, like a showcase whose owner was not
     * consulted.
     *
     * @return array<string, mixed>|null
     */
    public function forPage(bool $forOwner = true): ?array
    {
        if ($this->snapshot === null) {
            return null;
        }

        $snapshot = [...$this->snapshot, 'searching' => $this->lostPet->status === PostStatus::ACTIVE->value];

        if (! $forOwner) {
            $snapshot['finalists'] = array_map(fn (array $finalist): array => [...$finalist, 'url' => null], $snapshot['finalists'] ?? []);
        }

        return $snapshot;
    }
}
