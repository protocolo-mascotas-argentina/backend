<?php

namespace App\Models;

use App\Enums\AiUsageContext;
use Database\Factories\AiUsageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A single AI invocation's cost and token consumption. Records every agent prompt
 * across the platform ({@see AiUsageContext}) together with any web-search
 * (Tavily) credits it triggered, so spend can be monitored and aggregated.
 *
 * Token counts are exact (reported by the provider); costs are estimates derived
 * from the configured `config/ai_pricing.php` rates, as neither the LLM nor Tavily APIs
 * return billed amounts.
 *
 * @property AiUsageContext $context
 * @property int $prompt_tokens
 * @property int $completion_tokens
 * @property int $web_search_credits
 * @property float $ai_cost
 * @property float $web_search_cost
 * @property float $cost
 */
class AiUsage extends Model
{
    /** @use HasFactory<AiUsageFactory> */
    use HasFactory;

    protected $fillable = [
        'context',
        'subject_type',
        'subject_id',
        'provider',
        'model',
        'prompt_tokens',
        'completion_tokens',
        'cache_read_tokens',
        'cache_write_tokens',
        'reasoning_tokens',
        'web_search_credits',
        'ai_cost',
        'web_search_cost',
        'cost',
        'currency',
    ];

    protected function casts(): array
    {
        return [
            'context' => AiUsageContext::class,
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'cache_read_tokens' => 'integer',
            'cache_write_tokens' => 'integer',
            'reasoning_tokens' => 'integer',
            'web_search_credits' => 'integer',
            'ai_cost' => 'decimal:6',
            'web_search_cost' => 'decimal:6',
            'cost' => 'decimal:6',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function totalTokens(): int
    {
        return $this->prompt_tokens
            + $this->completion_tokens
            + $this->cache_read_tokens
            + $this->cache_write_tokens;
    }
}
