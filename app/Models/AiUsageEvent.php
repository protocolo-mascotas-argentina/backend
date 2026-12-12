<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $channel
 * @property string $action
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property array|null $filters
 * @property int|null $result_count
 * @property int|null $top_score
 * @property Carbon $created_at
 */
class AiUsageEvent extends Model
{
    use HasFactory;
    use MassPrunable;

    public const UPDATED_AT = null;

    public const CHANNEL_API = 'api';

    public const CHANNEL_MCP = 'mcp';

    /**
     * Scored agent searches. Their stored query describes a real family's pet,
     * so they are the only events pruned.
     */
    public const ACTION_MATCH = 'find_matching_pets';

    protected $fillable = [
        'channel',
        'action',
        'ip_address',
        'user_agent',
        'filters',
        'result_count',
        'top_score',
        'created_at',
    ];

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()
            ->where('action', self::ACTION_MATCH)
            ->where('created_at', '<', now()->subDays((int) config('biz.agent_search.log_days')));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
