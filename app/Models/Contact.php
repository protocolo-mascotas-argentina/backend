<?php

namespace App\Models;

use App\Utils\Instagram\InstagramHandle;
use App\Utils\WhatsApp\WhatsappNumber;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class Contact extends Model
{
    use HasFactory;
    use Notifiable, SoftDeletes;

    protected $fillable = [
        'firstname',
        'lastname',
        'birthdate',
        'gender',
        'nin',
        'job',
        'notes',
        'email',
        'mobile',
        'instagram',
        'user_id',
    ];

    protected $with = ['locations'];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'birthdate' => 'date',
    ];

    protected $dateFormat = 'Y-m-d';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function defaultLocation()
    {
        return $this->locations()->wherePivot('default', true)->first();
    }

    public function getDefaultAddressAttribute()
    {
        $location = $this->defaultLocation();
        if ($location) {
            return $location->fulladdress;
        }

        return '';
    }

    /**
     * @return HasMany<LostPet, $this>
     */
    public function lostPets(): HasMany
    {
        return $this->hasMany(LostPet::class);
    }

    /**
     * @return HasMany<FoundPet, $this>
     */
    public function foundPets(): HasMany
    {
        return $this->hasMany(FoundPet::class);
    }

    /**
     * @return BelongsToMany<Location, $this>
     */
    public function locations(): BelongsToMany
    {
        return $this->belongsToMany(Location::class)->withPivot(['alias', 'notes', 'default']);
    }

    /**
     * Accessor for Age.
     */
    public function getAgeAttribute()
    {
        return Carbon::parse($this->attributes['birthdate'])->age;
    }

    /**
     * Determine if is person's birthday.
     */
    public function isBirthday()
    {
        return Carbon::parse($this->attributes['birthdate'])->isBirthday();
    }

    /**
     * Accessor for Fullname.
     */
    public function getFullnameAttribute()
    {
        return Str::title("{$this->firstname} {$this->lastname}");
    }

    /**
     * Accessor for Fullname.
     */
    public function getShortnameAttribute()
    {
        return Str::title("{$this->firstname}").' '.Str::title(substr($this->lastname, 0, 1));
    }

    public function getFormattedMobile(): string
    {
        return WhatsappNumber::from($this->mobile);
    }

    /**
     * Handles arrive as "@user", as a pasted profile URL or with stray
     * punctuation; they are stored and read as the bare username.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function instagram(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => InstagramHandle::normalize($value),
            set: fn (?string $value): ?string => InstagramHandle::normalize($value),
        );
    }

    public function getInstagramUrl(): ?string
    {
        return InstagramHandle::url($this->attributes['instagram'] ?? null);
    }

    public function __toString(): string
    {
        return "Contacto({$this->id}) {$this->fullname}";
    }
}
