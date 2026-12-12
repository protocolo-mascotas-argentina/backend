<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Breed extends Model
{
    use HasFactory;

    protected $fillable = [
        'species',
        'name',
        'alt_name',
        'popularity',
        'description',
        'enabled',
        'merged_into_id',
    ];

    /**
     * The breed this one was merged into. A merged row stays so the ids
     * frozen in old submissions remain valid.
     *
     * @return BelongsTo<Breed, $this>
     */
    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(Breed::class, 'merged_into_id');
    }

    /**
     * @return HasMany<Pet, $this>
     */
    public function pets(): HasMany
    {
        return $this->hasMany(Pet::class);
    }

    /**
     * Breeds people may pick: merged ones are left out.
     *
     * @param  Builder<Breed>  $query
     */
    public function scopeCanonical(Builder $query): void
    {
        $query->whereNull('merged_into_id');
    }

    /**
     * The breed to store and filter by in place of this one.
     */
    public function resolved(): Breed
    {
        return $this->merged_into_id === null ? $this : $this->mergedInto;
    }

    /**
     * The id to store and filter by in place of the given one; unknown ids
     * pass through untouched.
     */
    public static function canonicalId(?int $breedId): ?int
    {
        if ($breedId === null) {
            return null;
        }

        return static::query()->whereKey($breedId)->value('merged_into_id') ?? $breedId;
    }
}
