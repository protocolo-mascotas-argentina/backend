<?php

namespace App\Models;

use App\Utils\Enums\OutreachTargetStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * The list of community groups a family should post their case in, curated by a
 * moderator over what the directory suggests. One plan per case (MMN).
 *
 * @property ?Carbon $notified_at
 */
class OutreachPlan extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'pet_id',
        'token',
        'created_by',
        'notified_email',
        'notified_at',
        'notified_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'notified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (OutreachPlan $plan): void {
            if (empty($plan->token)) {
                $plan->token = Str::random(48);
            }
        });
    }

    /**
     * @return BelongsTo<Pet, $this>
     */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<OutreachTarget, $this>
     */
    public function targets(): HasMany
    {
        return $this->hasMany(OutreachTarget::class)->orderBy('position')->orderBy('id');
    }

    public function publishedCount(): int
    {
        return $this->targets->where('status', OutreachTargetStatus::PUBLISHED)->count();
    }

    public function pendingCount(): int
    {
        return $this->targets->where('status', OutreachTargetStatus::PENDING)->count();
    }

    public function wasNotified(): bool
    {
        return $this->notified_at !== null;
    }

    /**
     * Link mailed to the family: the signature is what lets them tick groups off
     * without an account.
     */
    public function signedUrl(): string
    {
        return URL::signedRoute('pet.outreach.show', [
            'pet' => $this->pet_id,
            'token' => $this->token,
        ]);
    }
}
