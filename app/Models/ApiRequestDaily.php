<?php

namespace App\Models;

use App\Enums\ApiSurface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One day of API traffic per surface, route and status class, built nightly by
 * app:rollup-api-requests before raw rows are pruned. Holds no IPs, so it is
 * kept for good.
 *
 * @property int $id
 * @property Carbon $day
 * @property ApiSurface $surface
 * @property string $route
 * @property string $status_class
 * @property int $requests
 * @property int $p50_ms
 * @property int $p95_ms
 * @property int $max_ms
 * @property int $callers
 */
class ApiRequestDaily extends Model
{
    public const UNMATCHED_ROUTE = 'unmatched';

    protected $table = 'api_request_daily';

    public $timestamps = false;

    protected $fillable = [
        'day',
        'surface',
        'route',
        'status_class',
        'requests',
        'p50_ms',
        'p95_ms',
        'max_ms',
        'callers',
    ];

    protected function casts(): array
    {
        return [
            'day' => 'date',
            'surface' => ApiSurface::class,
            'requests' => 'integer',
            'p50_ms' => 'integer',
            'p95_ms' => 'integer',
            'max_ms' => 'integer',
            'callers' => 'integer',
        ];
    }
}
