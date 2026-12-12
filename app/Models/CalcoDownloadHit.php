<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One download of a calco package: when, from where and with what browser.
 *
 * @property int $id
 * @property int $calco_package_id
 * @property int|null $user_id
 * @property string|null $ip
 * @property string|null $user_agent
 * @property Carbon $created_at
 */
class CalcoDownloadHit extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'calco_package_id',
        'user_id',
        'ip',
        'user_agent',
    ];

    /**
     * @return BelongsTo<CalcoPackage, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(CalcoPackage::class, 'calco_package_id');
    }
}
