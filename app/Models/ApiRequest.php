<?php

namespace App\Models;

use App\Enums\ApiSurface;
use App\Settings\ApiMonitorSettings;
use Database\Factories\ApiRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One call to a watched API surface, written by ApiRequestRecorder after the
 * response is sent. Bodies are kept only for writes and MCP calls, redacted.
 * Raw rows are pruned after ApiMonitorSettings::retentionDays; the daily
 * rollup (ApiRequestDaily) keeps the trend.
 *
 * @property int $id
 * @property ApiSurface $surface
 * @property string $method
 * @property string|null $route
 * @property string $path
 * @property string|null $operation
 * @property int $status
 * @property int $duration_ms
 * @property string|null $ip
 * @property string|null $user_agent
 * @property int|null $exchange_partner_id
 * @property int|null $user_id
 * @property array<string, mixed>|null $query
 * @property array<string, string>|null $headers
 * @property array<array-key, mixed>|null $body
 * @property Carbon $created_at
 */
class ApiRequest extends Model
{
    /** @use HasFactory<ApiRequestFactory> */
    use HasFactory;

    use MassPrunable;

    public const UPDATED_AT = null;

    protected $fillable = [
        'surface',
        'method',
        'route',
        'path',
        'operation',
        'status',
        'duration_ms',
        'ip',
        'user_agent',
        'exchange_partner_id',
        'user_id',
        'query',
        'headers',
        'body',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'surface' => ApiSurface::class,
            'status' => 'integer',
            'duration_ms' => 'integer',
            'query' => 'array',
            'headers' => 'array',
            'body' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ExchangePartner, $this>
     */
    public function exchangePartner(): BelongsTo
    {
        return $this->belongsTo(ExchangePartner::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusClass(): string
    {
        return intdiv($this->status, 100).'xx';
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(app(ApiMonitorSettings::class)->retentionDays));
    }
}
