<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single raw result surfaced by the web search during a {@see WebSearchRun},
 * kept so operators can scrutinize what the search returned — including hits the
 * LLM discarded — and which account/platform each came from.
 *
 * @property string $url
 * @property ?string $platform
 * @property ?string $account
 * @property float $score
 * @property bool $promoted
 */
class WebSearchHit extends Model
{
    use HasFactory;

    protected $fillable = [
        'web_search_run_id',
        'pet_id',
        'query',
        'title',
        'url',
        'domain',
        'platform',
        'account',
        'score',
        'content',
        'promoted',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'float',
            'promoted' => 'boolean',
        ];
    }

    /**
     * Human readable name of the platform a hit was found on.
     *
     * The value stored on the hit comes from the search provider, so unknown
     * platforms fall back to a capitalised version of whatever arrived.
     */
    public static function labelForPlatform(?string $platform): string
    {
        return match ($platform) {
            'instagram' => 'Instagram',
            'facebook' => 'Facebook',
            'twitter' => 'X / Twitter',
            'tiktok' => 'TikTok',
            'web', null, '' => 'Web',
            default => ucfirst($platform),
        };
    }

    public function platformLabel(): string
    {
        return static::labelForPlatform($this->platform);
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(WebSearchRun::class, 'web_search_run_id');
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }
}
