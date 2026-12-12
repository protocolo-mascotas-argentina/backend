<?php

namespace App\Models;

use App\Enums\SighterAnswer;
use App\Enums\SighterStillThere;
use Database\Factories\SighterVerdictFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The sighter's own answer on one lost look-alike of the animal they saw:
 * "¡es este!" (with whether they share their contact and can hold it) or
 * "no es". Kept apart from community votes: it alerts the family and staff,
 * and with consent hands the family the sighter's contact.
 *
 * @property int $id
 * @property int $pet_sightseeing_id
 * @property int $quick_sightseeing_id
 * @property int $user_id
 * @property SighterAnswer $answer
 * @property bool $shares_contact
 * @property SighterStillThere|null $still_there
 * @property bool|null $can_hold
 * @property Carbon|null $alerted_at
 * @property Carbon|null $capped_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class SighterVerdict extends Model
{
    /** @use HasFactory<SighterVerdictFactory> */
    use HasFactory;

    protected $fillable = [
        'pet_sightseeing_id',
        'quick_sightseeing_id',
        'user_id',
        'answer',
        'shares_contact',
        'still_there',
        'can_hold',
        'alerted_at',
        'capped_at',
    ];

    protected function casts(): array
    {
        return [
            'answer' => SighterAnswer::class,
            'shares_contact' => 'boolean',
            'still_there' => SighterStillThere::class,
            'can_hold' => 'boolean',
            'alerted_at' => 'datetime',
            'capped_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<PetSightseeing, $this>
     */
    public function petSightseeing(): BelongsTo
    {
        return $this->belongsTo(PetSightseeing::class);
    }

    /**
     * @return BelongsTo<QuickSightseeing, $this>
     */
    public function quickSightseeing(): BelongsTo
    {
        return $this->belongsTo(QuickSightseeing::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isThisIsIt(): bool
    {
        return $this->answer === SighterAnswer::ThisIsIt;
    }

    /**
     * Whether the sighter is vouching for the pair with their contact.
     */
    public function vouchesWithContact(): bool
    {
        return $this->isThisIsIt() && $this->shares_contact;
    }

    public function isUrgent(): bool
    {
        return $this->isThisIsIt() && ($this->still_there === SighterStillThere::Yes || $this->can_hold === true);
    }
}
