<?php

namespace App\Models;

use App\Enums\JobRunStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One attempt of a queued job, written by JobRunRecorder from the queue
 * events. `failed_jobs` only keeps the last failure of a job; this keeps
 * every attempt (good or bad) for RETENTION_DAYS, so the admin can see when
 * a job last ran and whether it has worked since it failed.
 *
 * A run still `running` after a later attempt of the same uuid starts was
 * killed mid-way (timeout, deploy, OOM) and is marked `interrupted`.
 *
 * @property int $id
 * @property string|null $uuid
 * @property string $job
 * @property string $connection
 * @property string|null $queue
 * @property int $attempt
 * @property JobRunStatus $status
 * @property Carbon $started_at
 * @property Carbon|null $finished_at
 * @property int|null $duration_ms
 * @property int|null $peak_memory_mb
 * @property string|null $exception
 */
class JobRun extends Model
{
    use HasFactory;
    use MassPrunable;

    public const RETENTION_DAYS = 30;

    public $timestamps = false;

    protected $fillable = [
        'uuid',
        'job',
        'connection',
        'queue',
        'attempt',
        'status',
        'started_at',
        'finished_at',
        'duration_ms',
        'peak_memory_mb',
        'exception',
    ];

    protected function casts(): array
    {
        return [
            'status' => JobRunStatus::class,
            'attempt' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'duration_ms' => 'integer',
            'peak_memory_mb' => 'integer',
        ];
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('started_at', '<', now()->subDays(self::RETENTION_DAYS));
    }

    public function shortJob(): string
    {
        return class_basename($this->job);
    }

    public static function formatDuration(?int $milliseconds): string
    {
        if ($milliseconds === null) {
            return '—';
        }

        return $milliseconds < 1000
            ? $milliseconds.' ms'
            : number_format($milliseconds / 1000, 2, ',', '.').' s';
    }

    public function durationLabel(): string
    {
        return self::formatDuration($this->duration_ms);
    }

    public function exceptionHeadline(): ?string
    {
        if ($this->exception === null) {
            return null;
        }

        return strtok($this->exception, "\n") ?: null;
    }
}
