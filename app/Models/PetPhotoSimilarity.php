<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * How alike the photos of a lost post and a found or seen post look, by image
 * embeddings alone. Shadow data: it lives apart from {@see PetComparison} and
 * {@see PetSightseeing} and never moves their scores.
 *
 * `score` is the best cosine similarity across every photo pair (any angle);
 * `same_view_score` is the best among pairs labelled with the same angle, kept
 * so angle weighting can be evaluated against confirmed reunions later.
 *
 * @property int $lost_pet_id
 * @property string $counterpart_type
 * @property int $counterpart_id
 * @property float $score
 * @property float|null $same_view_score
 * @property int|null $best_lost_media_id
 * @property int|null $best_counterpart_media_id
 * @property string|null $best_views
 * @property int $compared_pairs
 * @property int $same_view_pairs
 * @property-read LostPet|null $lostPet
 * @property-read FoundPet|SeenPet|null $counterpart
 */
class PetPhotoSimilarity extends Model
{
    protected $fillable = [
        'lost_pet_id',
        'counterpart_type',
        'counterpart_id',
        'model',
        'score',
        'same_view_score',
        'best_lost_media_id',
        'best_counterpart_media_id',
        'best_views',
        'compared_pairs',
        'same_view_pairs',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'float',
            'same_view_score' => 'float',
            'compared_pairs' => 'integer',
            'same_view_pairs' => 'integer',
        ];
    }

    public function lostPet(): BelongsTo
    {
        return $this->belongsTo(LostPet::class);
    }

    public function counterpart(): MorphTo
    {
        return $this->morphTo();
    }
}
