<?php

namespace App\Models;

use App\Utils\Enums\SponsorCategory;
use App\Utils\Enums\SponsorStatus;
use App\Utils\Enums\SponsorVerificationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sponsor extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'category',
        'description',
        'website_url',
        'whatsapp_url',
        'contact_name',
        'contact_email',
        'contact_phone',
        'verification_status',
        'status',
        'verified_at',
        'verified_by',
        'suspension_reason',
    ];

    /**
     * Commercial and contact data never reaches a public view model.
     *
     * @var list<string>
     */
    protected $hidden = [
        'contact_name',
        'contact_email',
        'contact_phone',
    ];

    protected function casts(): array
    {
        return [
            'category' => SponsorCategory::class,
            'status' => SponsorStatus::class,
            'verification_status' => SponsorVerificationStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(SponsorContract::class);
    }

    public function creatives(): HasMany
    {
        return $this->hasMany(SponsorCreative::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopeServable(Builder $query): Builder
    {
        return $query
            ->where('status', SponsorStatus::Active)
            ->where('verification_status', SponsorVerificationStatus::Verified);
    }

    public function isVerified(): bool
    {
        return $this->verification_status === SponsorVerificationStatus::Verified
            && $this->verified_at !== null;
    }

    public function isServable(): bool
    {
        return $this->status === SponsorStatus::Active && $this->isVerified();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
