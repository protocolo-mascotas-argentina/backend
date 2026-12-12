<?php

namespace App\Models;

use App\Utils\Enums\ReadingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $ebook_id
 * @property string|null $current_chapter_id
 * @property int $scroll_position
 * @property int $reading_time_seconds
 * @property ReadingStatus $status
 * @property Carbon|null $started_at
 * @property Carbon|null $last_read_at
 * @property Carbon|null $completed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $user
 * @property-read Ebook $ebook
 */
class UserEbookProgress extends Model
{
    use HasFactory;

    protected $table = 'user_ebook_progress';

    protected $fillable = [
        'user_id',
        'ebook_id',
        'current_chapter_id',
        'scroll_position',
        'reading_time_seconds',
        'status',
        'started_at',
        'last_read_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReadingStatus::class,
            'scroll_position' => 'integer',
            'reading_time_seconds' => 'integer',
            'started_at' => 'datetime',
            'last_read_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ebook(): BelongsTo
    {
        return $this->belongsTo(Ebook::class);
    }

    /**
     * Update reading progress.
     */
    public function updateProgress(
        ?string $chapterId = null,
        ?int $scrollPosition = null,
        ?int $additionalSeconds = null
    ): self {
        if ($chapterId !== null) {
            $this->current_chapter_id = $chapterId;
        }

        if ($scrollPosition !== null) {
            $this->scroll_position = min(100, max(0, $scrollPosition));
        }

        if ($additionalSeconds !== null && $additionalSeconds > 0) {
            $this->reading_time_seconds += $additionalSeconds;
        }

        $this->last_read_at = now();

        // Auto-mark as in_progress if not started
        if ($this->status === ReadingStatus::NotStarted) {
            $this->markAsStarted();
        }

        $this->save();

        return $this;
    }

    /**
     * Mark reading as started.
     */
    public function markAsStarted(): self
    {
        if ($this->status === ReadingStatus::NotStarted) {
            $this->status = ReadingStatus::InProgress;
            $this->started_at = now();
            $this->save();
        }

        return $this;
    }

    /**
     * Mark reading as completed.
     */
    public function markAsCompleted(): self
    {
        $this->status = ReadingStatus::Completed;
        $this->completed_at = now();
        $this->scroll_position = 100;
        $this->save();

        return $this;
    }

    /**
     * Get progress percentage based on scroll position.
     */
    public function getProgressPercentage(): int
    {
        return $this->scroll_position;
    }

    /**
     * Get formatted reading time string.
     */
    public function getReadingTimeFormatted(): string
    {
        $seconds = $this->reading_time_seconds;

        if ($seconds < 60) {
            return $seconds.' seg';
        }

        $minutes = floor($seconds / 60);

        if ($minutes < 60) {
            return $minutes.' min';
        }

        $hours = floor($minutes / 60);
        $remainingMinutes = $minutes % 60;

        if ($remainingMinutes > 0) {
            return $hours.' h '.$remainingMinutes.' min';
        }

        return $hours.' h';
    }

    /**
     * Get current chapter info from ebook.
     *
     * @return array{id: string, title: string, order: int}|null
     */
    public function getCurrentChapter(): ?array
    {
        if (! $this->current_chapter_id || ! $this->ebook->chapters) {
            return null;
        }

        foreach ($this->ebook->chapters as $chapter) {
            if ($chapter['id'] === $this->current_chapter_id) {
                return $chapter;
            }
        }

        return null;
    }

    /**
     * Get or create progress for a user and ebook.
     */
    public static function getOrCreate(User $user, Ebook $ebook): self
    {
        return self::firstOrCreate(
            [
                'user_id' => $user->id,
                'ebook_id' => $ebook->id,
            ],
            [
                'status' => ReadingStatus::NotStarted,
                'scroll_position' => 0,
                'reading_time_seconds' => 0,
            ]
        );
    }
}
