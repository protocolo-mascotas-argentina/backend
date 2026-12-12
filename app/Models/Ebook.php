<?php

namespace App\Models;

use App\Utils\Enums\EbookStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property int $author_id
 * @property string $title
 * @property string $slug
 * @property string|null $description
 * @property string $content
 * @property array|null $chapters
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property int $estimated_reading_minutes
 * @property EbookStatus $status
 * @property Carbon|null $published_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $author
 * @property-read Collection|UserEbookProgress[] $userProgress
 */
class Ebook extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;
    use SoftDeletes;

    protected $fillable = [
        'author_id',
        'title',
        'slug',
        'description',
        'content',
        'chapters',
        'meta_title',
        'meta_description',
        'estimated_reading_minutes',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'chapters' => 'array',
            'status' => EbookStatus::class,
            'published_at' => 'datetime',
            'estimated_reading_minutes' => 'integer',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function userProgress(): HasMany
    {
        return $this->hasMany(UserEbookProgress::class);
    }

    public function progressForUser(?User $user): ?UserEbookProgress
    {
        if (! $user) {
            return null;
        }

        return $this->userProgress()->where('user_id', $user->id)->first();
    }

    public function isPublished(): bool
    {
        return $this->status === EbookStatus::Published
            && $this->published_at !== null
            && $this->published_at->isPast();
    }

    public function scopePublished($query)
    {
        return $query->where('status', EbookStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeDraft($query)
    {
        return $query->where('status', EbookStatus::Draft);
    }

    public function scopeArchived($query)
    {
        return $query->where('status', EbookStatus::Archived);
    }

    public function getMetaTitleAttribute($value): string
    {
        return $value ?? $this->title;
    }

    public function getMetaDescriptionAttribute($value): ?string
    {
        return $value ?? Str::limit(strip_tags($this->description ?? $this->content), 155);
    }

    public function getCoverImageUrl(): ?string
    {
        return $this->getFirstMediaUrl('cover');
    }

    public function getCoverImageThumbUrl(): ?string
    {
        return $this->getFirstMediaUrl('cover', 'thumb') ?: $this->getCoverImageUrl();
    }

    /**
     * Parse H2 headings from content and return as chapter array.
     *
     * @return array<int, array{id: string, title: string, order: int}>
     */
    public function parseChaptersFromContent(): array
    {
        $chapters = [];
        $order = 0;

        // Match markdown H2 headings (## Title)
        preg_match_all('/^##\s+(.+)$/m', $this->content, $matches);

        foreach ($matches[1] as $title) {
            $title = trim($title);
            $id = Str::slug($title);
            $chapters[] = [
                'id' => $id,
                'title' => $title,
                'order' => $order++,
            ];
        }

        return $chapters;
    }

    /**
     * Convert markdown content to HTML and add IDs to H2 headings.
     */
    public function getHtmlContent(): string
    {
        $html = \Markdown::convert($this->content)->getContent();

        // Add IDs to H2 tags for chapter navigation
        $html = preg_replace_callback(
            '/<h2>(.+?)<\/h2>/i',
            function ($matches) {
                $title = strip_tags($matches[1]);
                $id = Str::slug($title);

                return '<h2 id="'.$id.'">'.$matches[1].'</h2>';
            },
            $html
        );

        return $html;
    }

    /**
     * Calculate estimated reading time based on word count.
     * Uses 200 words per minute as average reading speed.
     */
    public function calculateReadingTime(): int
    {
        $wordCount = str_word_count(strip_tags($this->content));
        $minutes = (int) ceil($wordCount / 200);

        return max(1, $minutes);
    }

    public function getReadersCount(): int
    {
        return $this->userProgress()->count();
    }

    public function getCompletedReadersCount(): int
    {
        return $this->userProgress()
            ->where('status', 'completed')
            ->count();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this
            ->addMediaConversion('thumb')
            ->fit(Fit::Crop, 400, 600)
            ->quality(85)
            ->sharpen(10)
            ->nonQueued();

        $this
            ->addMediaConversion('og')
            ->fit(Fit::Crop, 1200, 630)
            ->quality(90)
            ->sharpen(10)
            ->nonQueued();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($ebook) {
            if (empty($ebook->slug)) {
                $ebook->slug = Str::slug($ebook->title);
            }
        });

        static::saving(function ($ebook) {
            // Auto-parse chapters from content
            $ebook->chapters = $ebook->parseChaptersFromContent();

            // Auto-calculate reading time
            $ebook->estimated_reading_minutes = $ebook->calculateReadingTime();
        });
    }
}
