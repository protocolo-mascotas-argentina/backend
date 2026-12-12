<?php

namespace App\Models;

use App\Utils\Enums\SponsorCreativeStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class SponsorCreative extends Model
{
    use HasFactory;

    protected $fillable = [
        'sponsor_id',
        'contract_id',
        'name',
        'logo_path',
        'message',
        'destination_url',
        'status',
        'rejection_reason',
        'approved_at',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => SponsorCreativeStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Sponsor::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(SponsorContract::class, 'contract_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query
            ->where('status', SponsorCreativeStatus::Approved)
            ->whereNotNull('approved_at');
    }

    public function isApproved(): bool
    {
        return $this->status === SponsorCreativeStatus::Approved && $this->approved_at !== null;
    }

    public function logoUrl(): ?string
    {
        if (empty($this->logo_path)) {
            return null;
        }

        return Storage::disk(config('sponsors.creative.logo_disk'))->url($this->logo_path);
    }
}
