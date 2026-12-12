<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A member's seat in a conversation, with their own read, email and archive
 * state. The team has no seat: see {@see Conversation::$staff_last_read_message_id}.
 *
 * @property int $id
 * @property int $conversation_id
 * @property int $user_id
 * @property ?int $last_read_message_id
 * @property ?int $emailed_message_id
 * @property ?Carbon $archived_at
 */
class ConversationParticipant extends Model
{
    protected $fillable = [
        'conversation_id',
        'user_id',
        'last_read_message_id',
        'emailed_message_id',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Whether an email already went out for a message they have not read yet,
     * in which case another one would just be noise.
     */
    public function hasPendingEmail(): bool
    {
        return $this->emailed_message_id !== null
            && $this->emailed_message_id > (int) $this->last_read_message_id;
    }
}
