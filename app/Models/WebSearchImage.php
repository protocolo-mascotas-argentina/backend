<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The source URL of a photo surfaced by the web search during a
 * {@see WebSearchRun}. Stored (never scraped) so an operator can preview all
 * gathered images at a glance and judge visual relevance.
 *
 * @property string $image_url
 * @property ?string $description
 * @property ?string $source_url
 */
class WebSearchImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'web_search_run_id',
        'pet_id',
        'query',
        'image_url',
        'description',
        'source_url',
    ];

    public function run(): BelongsTo
    {
        return $this->belongsTo(WebSearchRun::class, 'web_search_run_id');
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }
}
