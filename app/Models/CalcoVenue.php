<?php

namespace App\Models;

use App\Enums\CalcoVenueRegistrant;
use App\Enums\CalcoVenueType;
use Database\Factories\CalcoVenueFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A shop showing a Misión Mascota calco, registered by its owner or by the
 * difusor who stuck it there with the owner's permission. Nobody approves
 * it: staff only thank, hide or delete afterwards. The address is geocoded
 * for a future map and is not shown anywhere yet.
 *
 * @property int $id
 * @property int|null $registered_by
 * @property CalcoVenueRegistrant $registrant
 * @property string $name
 * @property CalcoVenueType $type
 * @property string $address
 * @property string $city
 * @property string $province
 * @property string|null $social
 * @property string|null $calco_reference
 * @property string $dedupe_key
 * @property float|null $lat
 * @property float|null $lng
 * @property string|null $formatted_address
 * @property Carbon $owner_consent_at
 * @property Carbon|null $thanked_at
 * @property int|null $thanked_by
 * @property Carbon|null $hidden_at
 * @property Carbon $created_at
 * @property-read User|null $registeredBy
 */
class CalcoVenue extends Model
{
    /** @use HasFactory<CalcoVenueFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'registered_by',
        'registrant',
        'name',
        'type',
        'address',
        'city',
        'province',
        'social',
        'calco_reference',
        'dedupe_key',
        'lat',
        'lng',
        'formatted_address',
        'owner_consent_at',
        'thanked_at',
        'thanked_by',
        'hidden_at',
    ];

    protected function casts(): array
    {
        return [
            'registrant' => CalcoVenueRegistrant::class,
            'type' => CalcoVenueType::class,
            'lat' => 'float',
            'lng' => 'float',
            'owner_consent_at' => 'datetime',
            'thanked_at' => 'datetime',
            'hidden_at' => 'datetime',
        ];
    }

    /**
     * Same shop name in the same city, however it was typed: what flags two
     * registrations as probably the same place.
     */
    public static function dedupeKeyFor(string $name, string $city): string
    {
        return Str::slug($name).'|'.Str::slug($city);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereNull('hidden_at');
    }
}
