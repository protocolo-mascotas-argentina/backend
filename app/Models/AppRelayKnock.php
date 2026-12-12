<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Carbon;

/**
 * A knock from the phone app, held so the phone it is meant for can fetch it
 * when the two phones never meet. The site cannot read it: `tuple` is the
 * signed CBOR tuple exactly as the sender's phone wrote it, with the note and
 * contact in a box sealed to the recipient's key. What the site sees is what
 * any phone carrying the case sees: which case, which sender key, when, and
 * for a reply, which recipient key.
 *
 * @property int $id
 * @property string $knock_key
 * @property string $case_id
 * @property string|null $recipient_key
 * @property string $sender_key
 * @property int $sent_at_ms
 * @property string $tuple
 * @property string $signature
 * @property Carbon $expires_at
 * @property Carbon|null $created_at
 */
class AppRelayKnock extends Model
{
    use Prunable;

    public const null UPDATED_AT = null;

    protected $fillable = [
        'knock_key',
        'case_id',
        'recipient_key',
        'sender_key',
        'sent_at_ms',
        'tuple',
        'signature',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at_ms' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('expires_at', '<', now());
    }
}
