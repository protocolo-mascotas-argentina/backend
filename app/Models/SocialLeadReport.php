<?php

namespace App\Models;

use App\Enums\SocialLeadCertainty;
use Database\Factories\SocialLeadReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One person attaching a social post to a case ({@see SocialLead}), with how
 * sure they were and which of their searches showed them the case.
 *
 * @property int $social_lead_id
 * @property int $user_id
 * @property SocialLeadCertainty $certainty
 * @property array<int, string> $found_by
 * @property ?float $photo_score
 */
class SocialLeadReport extends Model
{
    /** @use HasFactory<SocialLeadReportFactory> */
    use HasFactory;

    protected $fillable = [
        'social_lead_id',
        'user_id',
        'certainty',
        'found_by',
        'photo_score',
        'quick_search_id',
        'photo_lookup_id',
    ];

    protected function casts(): array
    {
        return [
            'certainty' => SocialLeadCertainty::class,
            'found_by' => 'array',
            'photo_score' => 'float',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(SocialLead::class, 'social_lead_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
