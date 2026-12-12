<?php

namespace App\Models;

use App\Traits\HasPublicReference;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A coincidence a partner platform proposed between one of our cases and one of
 * theirs. Quoted as MMI ("intercambio") in the receipt and to our moderators.
 *
 * @property int $id
 * @property string $origin_id
 * @property string $candidate_publisher
 * @property string $candidate_id
 * @property string $candidate_url
 * @property int|null $score
 * @property string|null $note
 * @property string $status
 * @property Carbon|null $reviewed_at
 */
class ExchangeMatchProposal extends Model
{
    use HasPublicReference;

    public const string RECEIVED = 'received';

    public const string REVIEWED = 'reviewed';

    public const string DISCARDED = 'discarded';

    protected $fillable = [
        'exchange_partner_id',
        'post_type',
        'post_id',
        'origin_id',
        'candidate_publisher',
        'candidate_id',
        'candidate_url',
        'score',
        'note',
        'status',
        'reviewed_at',
        'reviewed_by',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public static function referencePrefix(): string
    {
        return 'MMI';
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(ExchangePartner::class, 'exchange_partner_id');
    }

    public function post(): MorphTo
    {
        return $this->morphTo();
    }

    public function isPending(): bool
    {
        return $this->status === self::RECEIVED;
    }
}
