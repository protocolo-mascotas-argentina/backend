<?php

namespace App\Models;

use App\Utils\Enums\ZoneType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Canonical geographic unit. Reports keep their free-text location, but every
 * commercial agreement points at one of these rows so inventory can never be
 * fragmented by a typo.
 */
class Zone extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'type',
        'name',
        'slug',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => ZoneType::class,
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function contractZones(): HasMany
    {
        return $this->hasMany(SponsorContractZone::class, 'zone_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Accent and case insensitive key used to match free-text location fields.
     */
    public static function normalizeSlug(?string $name): ?string
    {
        $name = trim((string) $name);

        if ($name === '') {
            return null;
        }

        return Str::slug(Str::ascii($name));
    }

    public function fullName(): string
    {
        return $this->parent === null
            ? $this->name
            : $this->name.', '.$this->parent->name;
    }
}
