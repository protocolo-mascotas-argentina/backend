<?php

namespace App\Models;

use App\Enums\NotificationType;
use App\Enums\PushDeliveryStatus;
use Database\Factories\PushDeliveryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property ?string $notification_id
 * @property NotificationType $type
 * @property string $tag
 * @property ?string $url
 * @property PushDeliveryStatus $status
 * @property int $devices_sent
 * @property int $devices_failed
 * @property int $devices_expired
 * @property ?string $failure_reason
 * @property ?Carbon $clicked_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $user
 *
 * One push decided by PushGate. `notification_id` is the bell row it copies
 * (null for inbox messages, which never reach the bell).
 */
class PushDelivery extends Model
{
    /** @use HasFactory<PushDeliveryFactory> */
    use HasFactory;

    use MassPrunable;

    public const RETENTION_DAYS = 30;

    protected $fillable = [
        'user_id',
        'notification_id',
        'type',
        'tag',
        'url',
        'status',
        'devices_sent',
        'devices_failed',
        'devices_expired',
        'failure_reason',
        'clicked_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => NotificationType::class,
            'status' => PushDeliveryStatus::class,
            'devices_sent' => 'integer',
            'devices_failed' => 'integer',
            'devices_expired' => 'integer',
            'clicked_at' => 'datetime',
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
     * Keeps the column within its length whatever the push service sent.
     */
    public static function shortReason(string $reason): string
    {
        return mb_substr(trim($reason), 0, 500);
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(self::RETENTION_DAYS));
    }
}
