<?php

namespace App\Models;

use App\Enums\PhotoView;
use App\Services\PhotoSimilarity\VectorCodec;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One image embedding per pet photo and model, plus the angle the photo shows.
 *
 * A photo where the vision check found no visible animal is still stored, with
 * no vector, so it is not paid for again on the next run.
 *
 * @property int $media_id
 * @property int $pet_id
 * @property PhotoView|null $view
 * @property int|null $view_confidence
 * @property bool $pet_visible
 * @property string|null $vector
 */
class PetPhotoEmbedding extends Model
{
    protected $fillable = [
        'media_id',
        'pet_id',
        'view',
        'view_confidence',
        'pet_visible',
        'model',
        'dimensions',
        'vector',
        'tokens',
    ];

    protected function casts(): array
    {
        return [
            'view' => PhotoView::class,
            'view_confidence' => 'integer',
            'pet_visible' => 'boolean',
            'dimensions' => 'integer',
            'tokens' => 'integer',
        ];
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    public function hasVector(): bool
    {
        return $this->vector !== null && $this->vector !== '';
    }

    /**
     * @return array<int, float>
     */
    public function vectorValues(): array
    {
        return $this->hasVector() ? VectorCodec::decode($this->vector) : [];
    }
}
