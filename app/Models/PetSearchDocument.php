<?php

namespace App\Models;

use App\Actions\IndexPetSearchDocument;
use App\Enums\PetPostKind;
use App\Services\PhotoSimilarity\VectorCodec;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One searchable case for "Búsqueda rápida": the post's facts written out as
 * plain Spanish text, plus its embedding.
 *
 * The columns a search filters on (species, kind, date, coordinates) are
 * copied from the post and its location so the candidate query reads one
 * table. {@see IndexPetSearchDocument} keeps it in step with the
 * post, re-embedding only when the text actually changed.
 *
 * @property int $id
 * @property int $pet_id
 * @property PetPostKind $kind
 * @property int $post_id
 * @property string|null $species
 * @property string $status
 * @property int|null $user_id
 * @property Carbon|null $occurred_at
 * @property float|null $lat
 * @property float|null $lng
 * @property string $body
 * @property string $body_hash
 * @property string|null $description_hash
 * @property string|null $description_summary
 * @property array<int, string>|null $marks
 * @property string|null $model
 * @property int|null $dimensions
 * @property string|null $vector
 * @property string|null $embedded_hash
 * @property Carbon|null $indexed_at
 * @property-read Pet $pet
 */
class PetSearchDocument extends Model
{
    protected $fillable = [
        'pet_id',
        'kind',
        'post_id',
        'species',
        'status',
        'user_id',
        'occurred_at',
        'lat',
        'lng',
        'body',
        'body_hash',
        'description_hash',
        'description_summary',
        'marks',
        'model',
        'dimensions',
        'vector',
        'embedded_hash',
        'indexed_at',
    ];

    protected function casts(): array
    {
        return [
            'kind' => PetPostKind::class,
            'occurred_at' => 'datetime',
            'lat' => 'float',
            'lng' => 'float',
            'marks' => 'array',
            'dimensions' => 'integer',
            'indexed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Pet, $this>
     */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /**
     * Whether the stored vector was made from the current text by the
     * configured model.
     */
    public function hasCurrentVector(): bool
    {
        return $this->vector !== null
            && $this->embedded_hash === $this->body_hash
            && $this->model === (string) config('biz.photo_similarity.embedding_model');
    }

    /**
     * @return array<int, float>|null
     */
    public function vectorValues(): ?array
    {
        return $this->vector === null ? null : VectorCodec::decode($this->vector);
    }
}
