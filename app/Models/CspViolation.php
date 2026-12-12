<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One distinct Content-Security-Policy violation, written by CspReportRecorder from
 * the reports browsers POST to /api/csp-report. Repeats of the same violation (same
 * directive, blocked resource, page, file and line) only bump `hits` and
 * `last_seen_at`, so the table stays small and sorts by what to fix first.
 *
 * @property int $id
 * @property string $fingerprint
 * @property string $directive
 * @property string $blocked_uri
 * @property string $document_path
 * @property string|null $source_file
 * @property int|null $line_number
 * @property string|null $sample
 * @property string $disposition
 * @property int $hits
 * @property Carbon $first_seen_at
 * @property Carbon $last_seen_at
 */
class CspViolation extends Model
{
    use HasFactory;
    use MassPrunable;

    public const RETENTION_DAYS = 30;

    public $timestamps = false;

    protected $fillable = [
        'fingerprint',
        'directive',
        'blocked_uri',
        'document_path',
        'source_file',
        'line_number',
        'sample',
        'disposition',
        'hits',
        'first_seen_at',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'line_number' => 'integer',
            'hits' => 'integer',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('last_seen_at', '<', now()->subDays(self::RETENTION_DAYS));
    }
}
