<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A coincidence we told a partner about: one of our lost cases against a found
 * case it pushed to us, sent to its POST /matches after a moderator verified it.
 *
 * @property int $id
 * @property string $status
 * @property string|null $receipt
 * @property int|null $response_status
 * @property string|null $error
 * @property string|null $note
 * @property Carbon|null $sent_at
 * @property-read ExchangePartner $partner
 * @property-read ExchangeInboundCase $inboundCase
 * @property-read PetComparison $comparison
 */
class ExchangeOutboundMatch extends Model
{
    public const string PENDING = 'pending';

    public const string SENT = 'sent';

    public const string FAILED = 'failed';

    protected $fillable = [
        'exchange_partner_id',
        'exchange_inbound_case_id',
        'pet_comparison_id',
        'status',
        'receipt',
        'response_status',
        'error',
        'note',
        'sent_by',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'response_status' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(ExchangePartner::class, 'exchange_partner_id');
    }

    public function inboundCase(): BelongsTo
    {
        return $this->belongsTo(ExchangeInboundCase::class, 'exchange_inbound_case_id');
    }

    public function comparison(): BelongsTo
    {
        return $this->belongsTo(PetComparison::class, 'pet_comparison_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
