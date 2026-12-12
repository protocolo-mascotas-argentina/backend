<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One document a partner pushed for a case, kept as received.
 *
 * @property int $id
 * @property array<string, mixed> $document
 * @property Carbon|null $created_at
 */
class ExchangeInboundPayload extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['exchange_inbound_case_id', 'document'];

    protected function casts(): array
    {
        return ['document' => 'array'];
    }

    public function inboundCase(): BelongsTo
    {
        return $this->belongsTo(ExchangeInboundCase::class, 'exchange_inbound_case_id');
    }
}
