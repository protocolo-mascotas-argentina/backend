<?php

namespace App\Models;

use App\Traits\HasPublicReference;
use App\Utils\Enums\MatchCaseCloseReason;
use App\Utils\Enums\MatchCaseDecision;
use App\Utils\Enums\MatchCaseRole;
use App\Utils\Enums\MatchCaseState;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A coincidence that passed the "worth checking" gate and became a process the
 * two families walk through: discard, verify or confirm.
 *
 * The comparison that originated the case is deleted whenever one of the posts
 * reaches a terminal state, so score, distance and both post ids are copied
 * here and the case survives on its own.
 *
 * @property int $id
 * @property ?int $pet_comparison_id
 * @property int $lost_pet_id
 * @property int $found_pet_id
 * @property MatchCaseState $state
 * @property ?int $match_percent
 * @property ?int $score
 * @property ?int $distance
 * @property ?Carbon $whitelisted_at
 * @property ?int $whitelisted_by_user_id
 * @property ?string $whitelist_source
 * @property ?Carbon $notified_at
 * @property ?Carbon $last_reminder_at
 * @property ?Carbon $awaiting_counterpart_since
 * @property ?Carbon $expires_at
 * @property ?Carbon $closed_at
 * @property ?MatchCaseCloseReason $close_reason
 * @property ?string $whatsapp_group_url
 * @property ?Carbon $whatsapp_group_sent_at
 * @property ?Carbon $contacts_revealed_at
 * @property ?Carbon $contacts_hidden_at
 * @property ?int $contacts_hidden_by_user_id
 * @property ?Carbon $abuse_reported_at
 * @property-read ?LostPet $lostPet
 * @property-read ?FoundPet $foundPet
 */
class MatchCase extends Model
{
    use HasFactory;
    use HasPublicReference;
    use SoftDeletes;

    protected $fillable = [
        'pet_comparison_id',
        'lost_pet_id',
        'found_pet_id',
        'state',
        'match_percent',
        'score',
        'distance',
        'whitelisted_at',
        'whitelisted_by_user_id',
        'whitelist_source',
        'notified_at',
        'last_reminder_at',
        'awaiting_counterpart_since',
        'expires_at',
        'closed_at',
        'close_reason',
        'whatsapp_group_url',
        'whatsapp_group_set_by_user_id',
        'whatsapp_group_sent_at',
        'contacts_revealed_at',
        'contacts_hidden_at',
        'contacts_hidden_by_user_id',
        'abuse_reported_at',
        'reunited_pet_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state' => MatchCaseState::class,
            'close_reason' => MatchCaseCloseReason::class,
            'whitelisted_at' => 'datetime',
            'notified_at' => 'datetime',
            'last_reminder_at' => 'datetime',
            'awaiting_counterpart_since' => 'datetime',
            'expires_at' => 'datetime',
            'closed_at' => 'datetime',
            'whatsapp_group_sent_at' => 'datetime',
            'contacts_revealed_at' => 'datetime',
            'contacts_hidden_at' => 'datetime',
            'abuse_reported_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<PetComparison, $this>
     */
    public function petComparison(): BelongsTo
    {
        return $this->belongsTo(PetComparison::class);
    }

    /**
     * @return BelongsTo<LostPet, $this>
     */
    public function lostPet(): BelongsTo
    {
        return $this->belongsTo(LostPet::class);
    }

    /**
     * @return BelongsTo<FoundPet, $this>
     */
    public function foundPet(): BelongsTo
    {
        return $this->belongsTo(FoundPet::class);
    }

    /**
     * @return BelongsTo<ReunitedPet, $this>
     */
    public function reunitedPet(): BelongsTo
    {
        return $this->belongsTo(ReunitedPet::class);
    }

    /**
     * @return HasMany<MatchCaseParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(MatchCaseParticipant::class)->chaperone();
    }

    /**
     * @return HasMany<MatchCaseMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(MatchCaseMessage::class);
    }

    /**
     * @return HasMany<MatchCaseEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(MatchCaseEvent::class);
    }

    public function participantFor(MatchCaseRole $role): ?MatchCaseParticipant
    {
        return $this->participants->firstWhere('role', $role);
    }

    public function participantForUser(?User $user): ?MatchCaseParticipant
    {
        if (! $user instanceof User) {
            return null;
        }

        return $this->participants->firstWhere('user_id', $user->id);
    }

    /**
     * Both families can see each other's details: revealed when the case opened,
     * not taken back by a moderator, and the case did not end in a "no". A
     * finished reunion keeps them — they are still coordinating the handover.
     */
    public function contactsAreVisible(): bool
    {
        if ($this->contacts_revealed_at === null || $this->contacts_hidden_at !== null) {
            return false;
        }

        return $this->isOpen() || $this->state === MatchCaseState::ClosedReunited;
    }

    public function isOpen(): bool
    {
        return $this->state->isOpen();
    }

    public function hasDecision(MatchCaseDecision $decision): bool
    {
        return $this->participants->contains(
            fn (MatchCaseParticipant $participant): bool => $participant->decision === $decision
        );
    }

    public function isAwaitingCounterpart(): bool
    {
        return $this->awaiting_counterpart_since !== null && $this->state->isOpen();
    }

    public function url(): string
    {
        return route('match-cases.show', $this);
    }

    public static function referencePrefix(): string
    {
        return 'MMC';
    }

    public function __toString(): string
    {
        return "CASO_COINCIDENCIA {$this->reference()} PERDIDO_ID:'{$this->lost_pet_id}' ENCONTRADO_ID:'{$this->found_pet_id}'";
    }
}
