<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A member flagging a message they received for the team to review.
 *
 * @property int $id
 * @property int $message_id
 * @property int $reporter_id
 * @property ?string $reason
 * @property ?Carbon $resolved_at
 * @property ?int $resolved_by
 */
class MessageReport extends Model
{
    protected $fillable = [
        'message_id',
        'reporter_id',
        'reason',
        'resolved_at',
        'resolved_by',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }
}
