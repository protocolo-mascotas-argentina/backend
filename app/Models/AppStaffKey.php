<?php

namespace App\Models;

use App\Services\MobileApp\AppStaff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A phone linked to a staff account: the key it made for staff requests
 * only, never exported from the phone. What it may do is the account's
 * current permissions, checked on every request ({@see AppStaff}).
 *
 * @property int $id
 * @property int $user_id
 * @property string $staff_key
 * @property string $name
 * @property Carbon|null $last_used_at
 * @property Carbon|null $revoked_at
 * @property Carbon|null $created_at
 * @property-read User $user
 */
class AppStaffKey extends Model
{
    protected $fillable = ['user_id', 'staff_key', 'name', 'last_used_at', 'revoked_at'];

    protected $casts = [
        'last_used_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<AppStaffKey>  $query
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }
}
