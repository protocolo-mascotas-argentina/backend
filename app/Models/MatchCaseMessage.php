<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A line in the coincidence thread. A moderator may write on behalf of a family
 * that has no account, in which case both the author and the represented
 * participant are recorded.
 *
 * @property int $id
 * @property int $match_case_id
 * @property string $body
 * @property ?int $participant_id
 * @property ?int $posted_by_user_id
 * @property ?int $on_behalf_of_participant_id
 */
class MatchCaseMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'match_case_id',
        'body',
        'participant_id',
        'posted_by_user_id',
        'on_behalf_of_participant_id',
    ];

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
     * @return BelongsTo<MatchCaseParticipant, $this>
     */
    public function onBehalfOf(): BelongsTo
    {
        return $this->belongsTo(MatchCaseParticipant::class, 'on_behalf_of_participant_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by_user_id');
    }

    public function authorLabel(): string
    {
        if ($this->on_behalf_of_participant_id !== null) {
            return ($this->onBehalfOf?->displayName() ?? 'una familia').' (registrado por el equipo)';
        }

        if ($this->participant_id !== null) {
            return $this->participant?->displayName() ?? 'una familia';
        }

        return $this->author?->name ?: 'Equipo de Misión Mascota';
    }
}
