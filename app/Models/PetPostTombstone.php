<?php

namespace App\Models;

use App\Enums\PetPostKind;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * What is left of a pruned post: enough to count it in the site statistics and
 * to audit it, nothing that identifies a person (no user, contact or free text).
 * Kept forever. The photo is a small staff-only copy on the media-private disk.
 *
 * @property int $id
 * @property PetPostKind $kind
 * @property int $post_id
 * @property int|null $pet_id
 * @property string|null $species
 * @property string|null $gender
 * @property string|null $province
 * @property string|null $city
 * @property string|null $status
 * @property string|null $source
 * @property Carbon|null $occurred_at
 * @property Carbon|null $reported_at
 * @property Carbon|null $post_created_at
 * @property string|null $photo_path
 * @property int|null $quick_sightseeing_id
 * @property string|null $app_author_key
 * @property string|null $app_case_id
 * @property Carbon $pruned_at
 */
class PetPostTombstone extends Model
{
    public const string PHOTO_DISK = 'media-private';

    protected $fillable = [
        'kind',
        'post_id',
        'pet_id',
        'species',
        'gender',
        'province',
        'city',
        'status',
        'source',
        'occurred_at',
        'reported_at',
        'post_created_at',
        'photo_path',
        'quick_sightseeing_id',
        'app_author_key',
        'app_case_id',
        'pruned_at',
    ];

    protected function casts(): array
    {
        return [
            'kind' => PetPostKind::class,
            'occurred_at' => 'date',
            'reported_at' => 'date',
            'post_created_at' => 'datetime',
            'pruned_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<PetPostTombstone>  $query
     * @return Builder<PetPostTombstone>
     */
    public function scopeOfKind(Builder $query, PetPostKind $kind): Builder
    {
        return $query->where('kind', $kind->value);
    }

    public function reference(): ?string
    {
        return $this->pet_id !== null ? Pet::referencePrefix().' '.$this->pet_id : null;
    }
}
