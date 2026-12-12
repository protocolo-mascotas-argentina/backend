<?php

namespace App\Models;

use App\Enums\CalcoAccessRequestStatus;
use App\Enums\CalcoPlacement;
use Database\Factories\CalcoAccessRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Someone asking for the calco print files: who they are, where the calcos
 * will go and which models they want. Staff approve it for some models (the
 * ones asked for, plus any they tick) until approved_until, or reject it.
 * Access is the sum of a person's approved requests still in date.
 *
 * @property int $id
 * @property int $user_id
 * @property CalcoAccessRequestStatus $status
 * @property int $quantity
 * @property string $city
 * @property string $province
 * @property array<int, string> $placements
 * @property string|null $print_shop
 * @property string $reason
 * @property string|null $review_note
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $approved_until
 * @property Carbon $created_at
 * @property-read User $user
 * @property-read User|null $reviewer
 */
class CalcoAccessRequest extends Model
{
    /** @use HasFactory<CalcoAccessRequestFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'status',
        'quantity',
        'city',
        'province',
        'placements',
        'print_shop',
        'reason',
        'review_note',
        'reviewed_by',
        'reviewed_at',
        'approved_until',
    ];

    protected function casts(): array
    {
        return [
            'status' => CalcoAccessRequestStatus::class,
            'quantity' => 'integer',
            'placements' => 'array',
            'reviewed_at' => 'datetime',
            'approved_until' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Every model the request touches, asked for or added by staff.
     *
     * @return BelongsToMany<CalcoModel, $this>
     */
    public function models(): BelongsToMany
    {
        return $this->belongsToMany(CalcoModel::class, 'calco_access_request_model')
            ->withPivot(['requested', 'approved'])
            ->withTrashed();
    }

    /**
     * @return BelongsToMany<CalcoModel, $this>
     */
    public function requestedModels(): BelongsToMany
    {
        return $this->models()->wherePivot('requested', true);
    }

    /**
     * @return BelongsToMany<CalcoModel, $this>
     */
    public function approvedModels(): BelongsToMany
    {
        return $this->models()->wherePivot('approved', true);
    }

    /**
     * Approved and still in date.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeGranting(Builder $query): Builder
    {
        return $query->where('status', CalcoAccessRequestStatus::Approved)->where('approved_until', '>', now());
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', CalcoAccessRequestStatus::Pending);
    }

    /**
     * @return Collection<int, CalcoPlacement>
     */
    public function placementCases(): Collection
    {
        return collect($this->placements)->map(fn (string $value): ?CalcoPlacement => CalcoPlacement::tryFrom($value))->filter()->values();
    }
}
