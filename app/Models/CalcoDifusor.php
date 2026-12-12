<?php

namespace App\Models;

use Database\Factories\CalcoDifusorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Someone who offered to take Misión Mascota calcos to the shops of their
 * area. Their place is a barrio and a city, never a home address. Leaving
 * deletes the row.
 *
 * @property int $id
 * @property int $user_id
 * @property string $zone
 * @property string $city
 * @property string $province
 * @property string|null $phone
 * @property bool $needs_calcos
 * @property Carbon $created_at
 * @property-read User $user
 */
class CalcoDifusor extends Model
{
    /** @use HasFactory<CalcoDifusorFactory> */
    use HasFactory;

    protected $table = 'calco_difusores';

    protected $fillable = [
        'user_id',
        'zone',
        'city',
        'province',
        'phone',
        'needs_calcos',
    ];

    protected function casts(): array
    {
        return [
            'needs_calcos' => 'boolean',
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
     * The shops this person registered.
     *
     * @return HasMany<CalcoVenue, $this>
     */
    public function venues(): HasMany
    {
        return $this->hasMany(CalcoVenue::class, 'registered_by', 'user_id');
    }

    public function area(): string
    {
        return "{$this->zone}, {$this->city} ({$this->province})";
    }
}
