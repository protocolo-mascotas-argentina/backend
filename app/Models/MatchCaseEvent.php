<?php

namespace App\Models;

use App\Utils\Enums\MatchCaseEventType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Typed timeline entry. Only `created_at` is kept: events are never edited.
 *
 * @property int $id
 * @property int $match_case_id
 * @property MatchCaseEventType $type
 * @property ?int $actor_user_id
 * @property ?int $participant_id
 * @property array<string, mixed>|null $payload
 */
class MatchCaseEvent extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'match_case_id',
        'type',
        'actor_user_id',
        'participant_id',
        'payload',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MatchCaseEventType::class,
            'payload' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<MatchCase, $this>
     */
    public function matchCase(): BelongsTo
    {
        return $this->belongsTo(MatchCase::class);
    }

    /**
     * @return BelongsTo<MatchCaseParticipant, $this>
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(MatchCaseParticipant::class, 'participant_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /**
     * Human readable line for the timeline, with the detail the type carries.
     */
    public function summary(): string
    {
        $detail = $this->payload['detail'] ?? null;

        return $detail ? "{$this->type->label()}: {$detail}" : $this->type->label();
    }
}
