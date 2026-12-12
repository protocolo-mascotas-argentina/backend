<?php

namespace App\Models;

use App\Enums\BannedIdentifierType;
use Database\Factories\BannedIdentifierFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One entry of the ban list: an email, Google id or Facebook id that can no
 * longer open or link an account. Entries made from a ban keep the banned
 * user, so lifting the ban lifts them too; that link is cut when the user is
 * pruned and the entry stays for good.
 *
 * @property int $id
 * @property BannedIdentifierType $type
 * @property string $value_hash
 * @property string $display
 * @property int|null $user_id
 * @property string|null $reason
 * @property int|null $added_by
 * @property-read User|null $user
 * @property-read User|null $addedBy
 */
class BannedIdentifier extends Model
{
    /** @use HasFactory<BannedIdentifierFactory> */
    use HasFactory;

    protected $fillable = [
        'type',
        'value_hash',
        'display',
        'user_id',
        'reason',
        'added_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => BannedIdentifierType::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }
}
