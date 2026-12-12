<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Someone went through every case of a lost post's review, as it stood after
 * a given update. Kept per update, so the history survives new cases coming
 * in: a family that checked everything last week still shows it, and shows
 * whether they caught up with the latest update too.
 *
 * Completions are public on the pet's page (with the platform's public
 * identity: username and avatar, see UserAvatar) to credit the people behind
 * a search and encourage others to help.
 *
 * @property int $id
 * @property int $lost_pet_id
 * @property int|null $case_review_run_id
 * @property int $user_id
 * @property bool $is_owner
 * @property bool $is_staff
 * @property int $cases_count
 * @property int $seconds_watched
 * @property Carbon $completed_at
 * @property-read User $user
 * @property-read CaseReviewRun|null $run
 */
class CaseReviewCompletion extends Model
{
    protected $fillable = [
        'lost_pet_id',
        'case_review_run_id',
        'user_id',
        'is_owner',
        'is_staff',
        'cases_count',
        'seconds_watched',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_owner' => 'boolean',
            'is_staff' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(CaseReviewRun::class, 'case_review_run_id');
    }

    public function roleLabel(): string
    {
        return match (true) {
            $this->is_owner => 'familia',
            $this->is_staff => 'equipo',
            default => 'comunidad',
        };
    }
}
