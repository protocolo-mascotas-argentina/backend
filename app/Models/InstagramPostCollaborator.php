<?php

namespace App\Models;

use App\Enums\InstagramCollaboratorReason;
use App\Enums\InstagramCollaboratorStatus;
use Database\Factories\InstagramPostCollaboratorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One gathering invited to share one of our Instagram posts: why it was
 * chosen, and whether it accepted. Rows are the caps' count, the accept rate
 * and what pauses a gathering that never accepts.
 *
 * @property int $id
 * @property int $instagram_post_id
 * @property int $gathering_id
 * @property string $username
 * @property InstagramCollaboratorReason $reason
 * @property ?float $distance_km
 * @property InstagramCollaboratorStatus $status
 * @property ?Carbon $invited_at
 * @property ?Carbon $checked_at
 * @property ?Carbon $final_at no further look: accepted, declined, or still pending after the last check
 * @property ?string $error
 * @property Carbon $created_at
 */
class InstagramPostCollaborator extends Model
{
    /** @use HasFactory<InstagramPostCollaboratorFactory> */
    use HasFactory;

    protected $fillable = [
        'instagram_post_id',
        'gathering_id',
        'username',
        'reason',
        'distance_km',
        'status',
        'invited_at',
        'checked_at',
        'final_at',
        'error',
    ];

    protected function casts(): array
    {
        return [
            'reason' => InstagramCollaboratorReason::class,
            'status' => InstagramCollaboratorStatus::class,
            'distance_km' => 'float',
            'invited_at' => 'datetime',
            'checked_at' => 'datetime',
            'final_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<InstagramPost, $this>
     */
    public function instagramPost(): BelongsTo
    {
        return $this->belongsTo(InstagramPost::class);
    }

    /**
     * @return BelongsTo<Gathering, $this>
     */
    public function gathering(): BelongsTo
    {
        return $this->belongsTo(Gathering::class);
    }
}
