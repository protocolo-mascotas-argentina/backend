<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Profile extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = [
        'user_id',
        'name',
        'lastname',
        'bio',
        'role',
        'is_verified',
        'reputation',
        'location',
        'social_links',
        'is_public',
        'joined_at',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'is_public' => 'boolean',
        'reputation' => 'integer',
        'social_links' => 'array',
        'joined_at' => 'datetime',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatar')
            ->useDisk('public')
            ->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->fit(Fit::Crop, 160, 160)
            ->optimize()
            ->format('jpg')
            ->nonQueued();

        $this->addMediaConversion('large')
            ->optimize()
            ->format('jpg')
            ->nonQueued();
    }

    public function fullName(): Attribute
    {
        return Attribute::get(function () {
            $firstName = trim($this->name);

            $lastNameInitials = collect(explode(' ', trim($this->lastname)))
                ->filter()
                ->map(fn ($part) => Str::upper(Str::substr($part, 0, 1)).'.')
                ->implode(' ');

            return trim("{$firstName} {$lastNameInitials}");
        });
    }

    public function getAvatarUrl(): string
    {
        return $this->getFirstMediaUrl('avatar') ?: '/images/default-avatar.png';
    }

    public function getCompletionPercentageAttribute(): int
    {
        $fields = ['name', 'lastname', 'bio', 'role', 'location'];
        $filled = collect($fields)->filter(fn ($field) => filled($this->$field))->count();

        $socials = collect(['facebook', 'instagram'])->filter(fn ($key) => ! empty($this->social_links[$key] ?? null))->count();

        $avatar = $this->hasMedia('avatar') ? 1 : 0;

        $total = count($fields) + 2 + 1;

        return floor((($filled + $socials + $avatar) / $total) * 100);
    }
}
