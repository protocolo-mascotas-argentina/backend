<?php

namespace App\Models;

use App\Enums\FormFunnelStage;
use App\Enums\FormFunnelVariant;
use App\Utils\Enums\FormType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One moment of a lost or found wizard, written by FormFunnel. A form
 * submission only exists for the families that finished, so this is the only
 * record of the ones who opened the form and left, and of where they left.
 *
 * Each moment is counted once per form (unique on event, stage, step, field):
 * going back and forth between steps does not inflate the funnel.
 *
 * @property int $id
 * @property string $event_id
 * @property FormType $form_type
 * @property FormFunnelVariant $variant
 * @property int|null $user_id
 * @property FormFunnelStage $stage
 * @property string $step
 * @property string $field
 * @property Carbon $occurred_at
 */
class FormFunnelEvent extends Model
{
    use HasFactory;
    use MassPrunable;

    /**
     * Long enough to compare a baseline with the funnel after each change to
     * the forms, which ship weeks apart.
     */
    public const RETENTION_DAYS = 180;

    public $timestamps = false;

    protected $fillable = [
        'event_id',
        'form_type',
        'variant',
        'user_id',
        'stage',
        'step',
        'field',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'form_type' => FormType::class,
            'variant' => FormFunnelVariant::class,
            'stage' => FormFunnelStage::class,
            'occurred_at' => 'datetime',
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
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('occurred_at', '<', now()->subDays(self::RETENTION_DAYS));
    }
}
