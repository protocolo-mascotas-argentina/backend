<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A phone's signed "I met this key in person in this ISO week" (mm-mobile
 * `lib/receipts.ts`), kept so a carrier can count toward network velitas:
 * one per signer and subject, the newest week.
 *
 * @property int $id
 * @property string $signer_key
 * @property string $subject_key
 * @property string $week
 * @property string $tuple
 * @property string $signature
 * @property Carbon|null $updated_at
 */
class AppMeetingReceipt extends Model
{
    protected $fillable = [
        'signer_key',
        'subject_key',
        'week',
        'tuple',
        'signature',
    ];
}
