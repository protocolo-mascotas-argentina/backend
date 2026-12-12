<?php

namespace App\Models;

use App\Utils\Enums\ExternalPostStatus;
use App\Utils\Enums\Source;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Wrapper record for a post imported from an external network (currently
 * Instagram, scraped via Apify). Keeps external metadata and the raw scraped
 * payload separate from the platform's own posts, while linking to the
 * {@see Pet} and post-type record ({@see LostPet}/{@see FoundPet}/{@see SeenPet})
 * created for it so the matching engine can compare it like any other post.
 *
 * @property int $id
 * @property Source $source
 * @property string $external_id
 * @property string|null $original_url
 * @property string|null $handle
 * @property int|null $instagram_account_id
 * @property string|null $apify_run_id
 * @property array|null $raw
 * @property string|null $event_id
 * @property int|null $pet_id
 * @property string|null $detected_type
 * @property ExternalPostStatus $status
 * @property string|null $error
 * @property Carbon|null $imported_at
 */
class ExternalPost extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'source',
        'external_id',
        'original_url',
        'handle',
        'instagram_account_id',
        'apify_run_id',
        'raw',
        'event_id',
        'pet_id',
        'postable_type',
        'postable_id',
        'detected_type',
        'status',
        'error',
        'imported_at',
    ];

    protected function casts(): array
    {
        return [
            'source' => Source::class,
            'status' => ExternalPostStatus::class,
            'raw' => 'array',
            'imported_at' => 'datetime',
        ];
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    public function postable(): MorphTo
    {
        return $this->morphTo();
    }

    public function instagramAccount(): BelongsTo
    {
        return $this->belongsTo(InstagramAccount::class);
    }

    public function markStatus(ExternalPostStatus $status, ?string $error = null): void
    {
        $this->status = $status;
        $this->error = $error;
        $this->save();
    }

    public function scopeSource(Builder $query, Source $source): Builder
    {
        return $query->where('source', $source->value);
    }
}
