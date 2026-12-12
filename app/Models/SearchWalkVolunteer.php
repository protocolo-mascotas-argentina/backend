<?php

namespace App\Models;

use Database\Factories\SearchWalkVolunteerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A registered neighbour without a case who wants to be counted in for the
 * caminatas solidarias of their zone. Their location is a barrio and a
 * localidad, never a home address. Leaving deletes the row.
 *
 * @property int $id
 * @property int $user_id
 * @property int $location_id
 * @property string|null $phone
 * @property Carbon $opted_in_at
 * @property-read User $user
 * @property-read Location $location
 */
class SearchWalkVolunteer extends Model
{
    /** @use HasFactory<SearchWalkVolunteerFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'location_id',
        'phone',
        'opted_in_at',
    ];

    protected function casts(): array
    {
        return [
            'opted_in_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
