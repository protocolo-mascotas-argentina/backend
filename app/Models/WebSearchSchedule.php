<?php

namespace App\Models;

use App\Enums\WebSearchFrequency;
use App\Enums\WebSearchIntent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Per-intent web-search configuration and cadence for a single pet post. A lost
 * post has one row per {@see WebSearchIntent} that applies to it, letting admins
 * enable and throttle each objective independently.
 *
 * @property WebSearchIntent $intent
 * @property WebSearchFrequency $frequency
 * @property bool $enabled
 */
class WebSearchSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'post_type',
        'post_id',
        'pet_id',
        'intent',
        'enabled',
        'frequency',
        'last_run_at',
    ];

    protected function casts(): array
    {
        return [
            'intent' => WebSearchIntent::class,
            'frequency' => WebSearchFrequency::class,
            'enabled' => 'boolean',
            'last_run_at' => 'datetime',
        ];
    }

    public function post(): MorphTo
    {
        return $this->morphTo();
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /**
     * Whether the scheduler should run this intent now: enabled, and either never
     * run or last run longer ago than its frequency interval.
     */
    public function isDue(): bool
    {
        if (! $this->enabled) {
            return false;
        }

        if ($this->last_run_at === null) {
            return true;
        }

        return $this->last_run_at
            ->copy()
            ->addHours($this->frequency->intervalHours())
            ->isPast();
    }

    public function markRun(): void
    {
        $this->forceFill(['last_run_at' => now()])->save();
    }
}
