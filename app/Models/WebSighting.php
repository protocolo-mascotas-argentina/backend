<?php

namespace App\Models;

use App\Enums\WebSearchIntent;
use App\Enums\WebSightingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A candidate match for a reported pet, discovered on the public web under a
 * specific {@see WebSearchIntent} and pending human review.
 *
 * @property int $pet_id
 * @property WebSearchIntent $intent
 * @property string $url
 * @property string $url_hash
 * @property int $confidence
 * @property array<int, string>|null $matched
 * @property WebSightingStatus $status
 */
class WebSighting extends Model
{
    use HasFactory;

    protected $fillable = [
        'pet_id',
        'intent',
        'url',
        'url_hash',
        'title',
        'snippet',
        'source',
        'confidence',
        'matched',
        'extracted_name',
        'extracted_owner',
        'extracted_contact',
        'extracted_reward',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'intent' => WebSearchIntent::class,
            'confidence' => 'integer',
            'matched' => 'array',
            'status' => WebSightingStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Whether this sighting carries reusable contact/name details extracted from
     * a third party's post.
     */
    public function hasExtractedDetails(): bool
    {
        return $this->extracted_name || $this->extracted_owner
            || $this->extracted_contact || $this->extracted_reward;
    }

    /**
     * daisyUI tone for the confidence badge, so the number reads at a glance.
     */
    public function confidenceTone(): string
    {
        return match (true) {
            $this->confidence >= 80 => 'success',
            $this->confidence >= 60 => 'warning',
            default => 'error',
        };
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        return $this->pet?->getPostModel()?->getThumbnailURL();
    }

    public static function hashUrl(string $url): string
    {
        return hash('sha256', rtrim(strtolower(trim($url)), '/'));
    }
}
