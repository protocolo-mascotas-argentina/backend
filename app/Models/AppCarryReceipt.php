<?php

namespace App\Models;

use App\Services\MobileApp\CarryReceipts;
use App\Services\Velitas\Velitas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Two phones co-signed that a case with a post here passed from one to the
 * other in a live sync (mm-mobile `lib/carries.ts`). One per post and
 * receiver, ever. Once the receiver qualifies and the network may light, it
 * is a network velita: `lit_at` to `burns_out_at`. Every rule lives in
 * {@see CarryReceipts} and {@see Velitas}.
 *
 * @property int $id
 * @property string $case_id
 * @property int $pet_id
 * @property string|null $post_type
 * @property int|null $post_id
 * @property string $giver_key
 * @property string $receiver_key
 * @property string $week
 * @property string $tuple
 * @property string $giver_signature
 * @property string $receiver_signature
 * @property Carbon|null $lit_at
 * @property Carbon|null $burns_out_at
 * @property-read LostPet|FoundPet|null $post
 */
class AppCarryReceipt extends Model
{
    protected $fillable = [
        'case_id',
        'pet_id',
        'post_type',
        'post_id',
        'giver_key',
        'receiver_key',
        'week',
        'tuple',
        'giver_signature',
        'receiver_signature',
        'lit_at',
        'burns_out_at',
    ];

    protected function casts(): array
    {
        return [
            'pet_id' => 'integer',
            'lit_at' => 'datetime',
            'burns_out_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function post(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @param  Builder<AppCarryReceipt>  $query
     */
    public function scopeForPost(Builder $query, LostPet|FoundPet $post): void
    {
        $query->where('post_type', $post->getMorphClass())->where('post_id', $post->getKey());
    }

    /**
     * Network velitas still burning.
     *
     * @param  Builder<AppCarryReceipt>  $query
     */
    public function scopeLit(Builder $query): void
    {
        $query->whereNotNull('lit_at')->where('burns_out_at', '>', now());
    }
}
