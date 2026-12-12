<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One person signed up to a charla. Writes go through
 * {@see Meetup::attendees()}; this model is for reading the list.
 *
 * @property Carbon $created_at
 */
class MeetupAttendee extends Model
{
    /**
     * @return BelongsTo<Meetup, $this>
     */
    public function meetup(): BelongsTo
    {
        return $this->belongsTo(Meetup::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
