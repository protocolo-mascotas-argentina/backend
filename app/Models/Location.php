<?php

namespace App\Models;

use App\Traits\Geographical;
use App\Traits\HasGeoCoordinates;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use Geographical;
    use HasFactory;
    use HasGeoCoordinates;

    protected $fillable = [
        'title',
        'country',
        'state',
        'city',
        'zone',
        'postal_code',
        'street',
        'number',
        'extra',
        'floor',
        'apt',
        'phone',
        'notes',
        'lat',
        'lng',
        'formatted_address',
        'accuracy',
        'geocoding_response',
    ];

    //    public function clients()
    //    {
    //        return $this->belongsToMany(Client::class)->withPivot('default');
    //    }

    public function lostPets()
    {
        return $this->hasMany(LostPet::class);
    }

    public function foundPets()
    {
        return $this->hasMany(FoundPet::class);
    }

    public function getStreetNumAttribute()
    {
        return $this->attributes['street'].' '.
               $this->attributes['number'];
    }

    public function getGeocoderAddressAttribute()
    {
        if ($this->attributes['street'] === null) {
            return $this->attributes['zone'].', '.
                   $this->attributes['city'].', '.
                   'Argentina';
        }

        return $this->streetNum.', '.
               $this->attributes['postal_code'].' '.
               $this->attributes['zone'].', '.
               $this->attributes['city'].', '.
               'Argentina';
    }

    public function getFullAddressAttribute()
    {
        return $this->streetNum.' '.
               $this->attributes['floor'].' '.
               $this->attributes['apt'];
    }

    /**
     * Street, zone (postal code) and province, leaving out the parts a post
     * never had: quick sightings carry only a zone.
     */
    public function getFriendlyAddressAttribute(): string
    {
        $zone = trim((string) $this->zone);

        if (filled($this->postal_code)) {
            $zone = trim("{$zone} ({$this->postal_code})");
        }

        return collect([trim(preg_replace('/\s+/', ' ', (string) $this->fulladdress)), $zone, trim((string) $this->state)])
            ->filter(fn (string $part) => $part !== '')
            ->implode(', ');
    }

    public function getFriendlyAreaAttribute()
    {
        if (empty($this->postal_code)) {
            return "{$this->zone}, {$this->city}, {$this->state}";
        }

        return "{$this->zone} ({$this->postal_code}), {$this->city}, {$this->state}";
    }

    public function hasCoordinates(): bool
    {
        return ! empty($this->lat) && ! empty($this->lng);
    }

    /**
     * Return Lat,Lng coordinates string
     *
     * @return string lat,lng Coordinates string
     */
    public function getCoordinatesString()
    {
        if (! $this->hasCoordinates()) {
            return '';
        }

        return "{$this->lat},{$this->lng}";
    }

    public function getCoordinatesArray(): array
    {
        if (! $this->hasCoordinates()) {
            return [];
        }

        return [
            'lat' => floatval($this->lat),
            'lng' => floatval($this->lng),
        ];
    }
}
