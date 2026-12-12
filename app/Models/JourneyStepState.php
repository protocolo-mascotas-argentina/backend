<?php

namespace App\Models;

use App\Enums\JourneyStepSource;
use App\Enums\JourneyStepStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * What a given case did with a given step. `due_at` is denormalised from the
 * step's day offset and the journey's anchor so the mailer can find what is due
 * with one query.
 *
 * @property JourneyStepStatus $status
 * @property JourneyStepSource $source
 * @property ?JourneyStep $step
 * @property ?JourneyProgress $progress
 * @property ?User $completer
 * @property ?Carbon $due_at
 * @property ?Carbon $snoozed_until
 * @property ?Carbon $completed_at
 */
class JourneyStepState extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'journey_progress_id',
        'journey_step_id',
        'status',
        'source',
        'due_at',
        'completed_at',
        'completed_by',
        'snoozed_until',
        'emailed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => JourneyStepStatus::class,
            'source' => JourneyStepSource::class,
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
            'snoozed_until' => 'datetime',
            'emailed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<JourneyProgress, $this>
     */
    public function progress(): BelongsTo
    {
        return $this->belongsTo(JourneyProgress::class, 'journey_progress_id');
    }

    /**
     * @return BelongsTo<JourneyStep, $this>
     */
    public function step(): BelongsTo
    {
        return $this->belongsTo(JourneyStep::class, 'journey_step_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function isDone(): bool
    {
        return $this->status === JourneyStepStatus::Done;
    }

    /**
     * A snooze that has not run out yet still hides the step.
     */
    public function isSnoozed(): bool
    {
        return $this->status === JourneyStepStatus::Snoozed
            && $this->snoozed_until !== null
            && $this->snoozed_until->isFuture();
    }

    /**
     * Open means the family still has something to do here.
     */
    public function isOpen(): bool
    {
        return $this->status === JourneyStepStatus::Pending || $this->status === JourneyStepStatus::Snoozed;
    }

    /**
     * @param  Builder<JourneyStepState>  $query
     * @return Builder<JourneyStepState>
     */
    public function scopeDue(Builder $query): Builder
    {
        return $query
            ->whereIn('status', [JourneyStepStatus::Pending->value, JourneyStepStatus::Snoozed->value])
            ->where('due_at', '<=', now())
            ->where(function (Builder $query): void {
                $query->whereNull('snoozed_until')->orWhere('snoozed_until', '<=', now());
            });
    }
}
