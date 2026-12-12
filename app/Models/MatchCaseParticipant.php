<?php

namespace App\Models;

use App\Utils\Enums\MatchCaseDecision;
use App\Utils\Enums\MatchCaseDecisionReason;
use App\Utils\Enums\MatchCaseRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * One side of a coincidence. It may be a registered user, a bare contact, or
 * both; either way it carries an opaque token so the family can act on the case
 * straight from the email without logging in.
 *
 * @property int $id
 * @property int $match_case_id
 * @property MatchCaseRole $role
 * @property ?int $user_id
 * @property ?int $contact_id
 * @property ?string $email
 * @property ?string $mobile
 * @property ?string $name
 * @property string $token
 * @property ?Carbon $token_revoked_at
 * @property MatchCaseDecision $decision
 * @property ?MatchCaseDecisionReason $decision_reason
 * @property ?string $decision_note
 * @property ?Carbon $decided_at
 * @property ?int $acted_by_user_id
 * @property ?Carbon $notified_at
 * @property ?Carbon $contacts_seen_at
 */
class MatchCaseParticipant extends Model
{
    use HasFactory;

    /**
     * Every notification, contact card and display name of a side reads its
     * account and contact, so they come along whenever participants load.
     *
     * @var list<string>
     */
    protected $with = ['user', 'contact'];

    protected $fillable = [
        'match_case_id',
        'role',
        'user_id',
        'contact_id',
        'email',
        'mobile',
        'name',
        'token',
        'token_revoked_at',
        'decision',
        'decision_reason',
        'decision_note',
        'decided_at',
        'acted_by_user_id',
        'notified_at',
        'last_seen_at',
        'contacts_seen_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => MatchCaseRole::class,
            'decision' => MatchCaseDecision::class,
            'decision_reason' => MatchCaseDecisionReason::class,
            'decided_at' => 'datetime',
            'token_revoked_at' => 'datetime',
            'notified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'contacts_seen_at' => 'datetime',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (MatchCaseParticipant $participant): void {
            if (empty($participant->token)) {
                $participant->token = Str::random(48);
            }
        });
    }

    /**
     * @return BelongsTo<MatchCase, $this>
     */
    public function matchCase(): BelongsTo
    {
        return $this->belongsTo(MatchCase::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by_user_id');
    }

    public function post(): LostPet|FoundPet|null
    {
        $case = $this->matchCase;

        return $this->role === MatchCaseRole::Lost ? $case?->lostPet : $case?->foundPet;
    }

    public function displayName(): string
    {
        $name = $this->name ?: $this->user?->name;

        return $name ?: 'la familia';
    }

    public function hasDecided(): bool
    {
        return $this->decision !== MatchCaseDecision::None;
    }

    public function hasUsableToken(): bool
    {
        return $this->token_revoked_at === null;
    }

    public function tokenUrl(): string
    {
        return route('match-cases.show-token', ['matchCase' => $this->match_case_id, 'token' => $this->token]);
    }

    /**
     * Where this participant should be pointed at: their private link when they
     * cannot log in, the plain case page otherwise.
     */
    public function actionUrl(): string
    {
        return $this->hasUsableToken()
            ? $this->tokenUrl()
            : route('match-cases.show', $this->match_case_id);
    }
}
