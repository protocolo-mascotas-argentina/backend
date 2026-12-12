<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Gathering extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'zone',
        'email',
        'whatsapp',
        'facebook_url',
        'instagram_url',
        'instagram_handle',
        'instagram_handle_checked_at',
        'instagram_handle_found',
        'instagram_collab_opted_in_at',
        'instagram_collab_opted_in_by',
        'instagram_center_lat',
        'instagram_center_lng',
        'instagram_radius_km',
        'instagram_paused_at',
        'instagram_pause_reason',
        'website',
        'is_verified',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'is_active' => 'boolean',
        'instagram_handle_checked_at' => 'datetime',
        'instagram_handle_found' => 'boolean',
        'instagram_collab_opted_in_at' => 'datetime',
        'instagram_center_lat' => 'float',
        'instagram_center_lng' => 'float',
        'instagram_radius_km' => 'integer',
        'instagram_paused_at' => 'datetime',
    ];

    /**
     * Radii a gathering can pick for the cases it is invited to share.
     */
    public const INSTAGRAM_RADII_KM = [5, 10, 25, 50];

    protected $appends = ['avatar_url'];

    /**
     * Kept out of the public JSON listing.
     *
     * @var list<string>
     */
    protected $hidden = [
        'instagram_handle_checked_at',
        'instagram_handle_found',
        'instagram_collab_opted_in_by',
        'instagram_center_lat',
        'instagram_center_lng',
        'instagram_radius_km',
        'instagram_paused_at',
        'instagram_pause_reason',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($gathering) {
            if (empty($gathering->slug)) {
                $gathering->slug = Str::slug($gathering->name);

                // Ensure unique slug
                $originalSlug = $gathering->slug;
                $count = 1;

                while (static::where('slug', $gathering->slug)->exists()) {
                    $gathering->slug = $originalSlug.'-'.$count;
                    $count++;
                }
            }
        });
    }

    // Relationships

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function admins(): BelongsToMany
    {
        return $this->users()->wherePivot('role', 'admin');
    }

    public function members(): BelongsToMany
    {
        return $this->users()->wherePivot('role', 'member');
    }

    public function lostPets(): BelongsToMany
    {
        return $this->belongsToMany(LostPet::class)
            ->withPivot(['assigned_by', 'status', 'notes', 'assigned_at'])
            ->withTimestamps();
    }

    public function activeLostPets(): BelongsToMany
    {
        return $this->lostPets()->wherePivot('status', 'active');
    }

    /**
     * @return BelongsToMany<FoundPet, $this>
     */
    public function foundPets(): BelongsToMany
    {
        return $this->belongsToMany(FoundPet::class)
            ->withPivot(['assigned_by', 'status', 'notes', 'assigned_at'])
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<FoundPet, $this>
     */
    public function activeFoundPets(): BelongsToMany
    {
        return $this->foundPets()->wherePivot('status', 'active');
    }

    /**
     * Invitations to share our Instagram posts.
     *
     * @return HasMany<InstagramPostCollaborator, $this>
     */
    public function instagramCollaborations(): HasMany
    {
        return $this->hasMany(InstagramPostCollaborator::class);
    }

    /**
     * Opted in to share our posts, with an account and not paused. The
     * verified and active checks are {@see scopeInvitableOnInstagram()}'s.
     */
    public function collaboratesOnInstagram(): bool
    {
        return $this->instagram_collab_opted_in_at !== null
            && filled($this->instagram_handle)
            && $this->instagram_paused_at === null;
    }

    public function hasInstagramArea(): bool
    {
        return $this->instagram_center_lat !== null && $this->instagram_center_lng !== null && $this->instagram_radius_km !== null;
    }

    /**
     * Gatherings we may invite as collaborators right now.
     *
     * @param  Builder<Gathering>  $query
     * @return Builder<Gathering>
     */
    public function scopeInvitableOnInstagram(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where('is_verified', true)
            ->whereNotNull('instagram_collab_opted_in_at')
            ->whereNotNull('instagram_handle')
            ->whereNull('instagram_paused_at');
    }

    // Media Library

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatar')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // Optimize original file
        $this->addMediaConversion('optimized-original')
            ->width(800)
            ->height(800)
            ->fit(Fit::Max, 800, 800)
            ->optimize()
            ->format('jpg')
            ->quality(85)
            ->keepOriginalImageFormat()
            ->performOnCollections('avatar')
            ->nonQueued();

        $this->addMediaConversion('thumb')
            ->fit(Fit::Crop, 300, 300)
            ->optimize()
            ->format('jpg')
            ->quality(85)
            ->nonQueued();

        $this->addMediaConversion('large')
            ->fit(Fit::Crop, 600, 600)
            ->optimize()
            ->format('jpg')
            ->quality(85)
            ->nonQueued();
    }

    // Helper Methods

    public function isAdmin(User $user): bool
    {
        return $this->users()->wherePivot('role', 'admin')->where('users.id', $user->id)->exists();
    }

    public function isMember(User $user): bool
    {
        return $this->users()->where('users.id', $user->id)->exists();
    }

    public function getAvatarUrl(): string
    {
        return $this->getFirstMediaUrl('avatar') ?: '/images/default-gathering.png';
    }

    public function getAvatarUrlAttribute(): string
    {
        return $this->getAvatarUrl();
    }

    // Query Scopes

    /**
     * @param  Builder<Gathering>  $query
     * @return Builder<Gathering>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    public function scopeByZone($query, string $zone)
    {
        return $query->where('zone', $zone);
    }
}
