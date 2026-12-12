<?php

namespace App\Models;

use App\Enums\AppReportReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A phone reporting a case it received (mm-mobile). The case comes as the
 * reporter saw it, with its small photos, only to the site: staff decide
 * whether to remove it from every phone. Document and photos are purged 30
 * days after review; the row stays as history.
 *
 * @property int $id
 * @property string $reporter_key
 * @property string $case_id
 * @property int $case_version
 * @property string $author_key
 * @property AppReportReason $reason
 * @property ?string $note
 * @property ?array<string, mixed> $document
 * @property ?list<array{path: string, digest: string}> $photos
 * @property ?string $ip_address
 * @property ?Carbon $resolved_at
 * @property ?int $resolved_by
 * @property ?string $resolution
 * @property ?Carbon $purged_at
 * @property Carbon $created_at
 */
class AppModerationReport extends Model
{
    protected $fillable = [
        'reporter_key',
        'case_id',
        'case_version',
        'author_key',
        'reason',
        'note',
        'document',
        'photos',
        'ip_address',
        'resolved_at',
        'resolved_by',
        'resolution',
        'purged_at',
    ];

    protected function casts(): array
    {
        return [
            'reason' => AppReportReason::class,
            'document' => 'array',
            'photos' => 'array',
            'resolved_at' => 'datetime',
            'purged_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * @return HasMany<AppModerationTombstone, $this>
     */
    public function tombstones(): HasMany
    {
        return $this->hasMany(AppModerationTombstone::class, 'report_id');
    }
}
