<?php

namespace App\Models;

use App\Enums\AppReportReason;
use App\Enums\AppTombstoneKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A removal every phone obeys: signed by the site's operational key, whose
 * certificate the root key in the app signed. Never lifted.
 *
 * @property int $id
 * @property AppTombstoneKind $kind
 * @property string $target
 * @property ?string $author_key
 * @property AppReportReason $reason
 * @property int $issued_ms
 * @property int $until_ms
 * @property string $op_key
 * @property string $signature
 * @property int $cert_from_ms
 * @property int $cert_until_ms
 * @property string $cert_signature
 * @property ?int $report_id
 * @property ?int $issued_by
 * @property Carbon $created_at
 */
class AppModerationTombstone extends Model
{
    protected $fillable = [
        'kind',
        'target',
        'author_key',
        'reason',
        'issued_ms',
        'until_ms',
        'op_key',
        'signature',
        'cert_from_ms',
        'cert_until_ms',
        'cert_signature',
        'report_id',
        'issued_by',
    ];

    protected function casts(): array
    {
        return [
            'kind' => AppTombstoneKind::class,
            'reason' => AppReportReason::class,
            'issued_ms' => 'integer',
            'until_ms' => 'integer',
            'cert_from_ms' => 'integer',
            'cert_until_ms' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<AppModerationReport, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(AppModerationReport::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /**
     * What phones read: the signed fields and the certificate of the key that signed them.
     *
     * @return array<string, mixed>
     */
    public function toWire(): array
    {
        return [
            'kind' => $this->kind->value,
            'target' => $this->target,
            'au' => $this->author_key,
            'reason' => $this->reason->value,
            't' => $this->issued_ms,
            'until' => $this->until_ms,
            'op' => $this->op_key,
            'sig' => $this->signature,
            'cert' => ['from' => $this->cert_from_ms, 'until' => $this->cert_until_ms, 'sig' => $this->cert_signature],
        ];
    }
}
