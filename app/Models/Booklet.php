<?php

namespace App\Models;

use App\Utils\Enums\BookletMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class Booklet extends Model
{
    use HasFactory;
    use HasSlug;

    protected $fillable = [
        'name',
        'excerpt',
        'price',
        'mode',
        'position',
        'category',
        'edition',
        'published_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'edition' => 'date',
    ];

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Get the options for generating the slug.
     */
    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug');
    }

    public function getThumbnailURL(): ?string
    {
        $slug = $this->slug;

        $filePath = '/public/booklets/'.$slug.'.png';

        if (! Storage::exists($filePath)) {
            return null;
        }

        return asset('/storage/booklets/'.$slug.'.png');
    }

    public function getHitsCount(): ?int
    {
        $cacheKey = 'page_hits_count_'.$this->slug;

        return Cache::remember($cacheKey, 60 * 30, function () {
            return PageHit::where('identifier', $this->slug)->count();
        });
    }

    public function isFree(): bool
    {
        return $this->price == 0.0;
    }

    public function isMembersOnly(): bool
    {
        return $this->mode == BookletMode::MEMBERS_ONLY->value;
    }
}
