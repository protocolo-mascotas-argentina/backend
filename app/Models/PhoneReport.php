<?php

namespace App\Models;

use App\Utils\Enums\PhoneReportChannel;
use App\Utils\Enums\PhoneReportReason;
use Database\Factories\PhoneReportFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhoneReport extends Model
{
    /** @use HasFactory<PhoneReportFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'phone_raw',
        'phone_normalized',
        'reason',
        'channel',
        'call_datetime',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'reason' => PhoneReportReason::class,
            'channel' => PhoneReportChannel::class,
            'call_datetime' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeByNormalizedPhone(Builder $query, string $phone): Builder
    {
        return $query->where('phone_normalized', self::normalizePhone($phone));
    }

    /**
     * Normalize Argentine phone numbers to 549XXXXXXXXXX format.
     * Handles various input formats:
     * - +54 9 11 1234-5678
     * - 011 1234-5678
     * - 15 1234-5678
     * - 1112345678
     */
    public static function normalizePhone(string $phone): string
    {
        // Remove all non-digit characters
        $digits = preg_replace('/\D/', '', $phone);

        // Remove leading zeros
        $digits = ltrim($digits, '0');

        // If starts with 54, it's already with country code
        if (str_starts_with($digits, '54')) {
            $digits = substr($digits, 2);
        }

        // Remove leading 9 if present (mobile prefix)
        if (str_starts_with($digits, '9')) {
            $digits = substr($digits, 1);
        }

        // Remove 15 prefix if present (old mobile format)
        if (str_starts_with($digits, '15')) {
            $digits = substr($digits, 2);
        }

        // For Buenos Aires numbers starting with 11, keep as is
        // For other area codes, they should already be in correct format

        // Return normalized format: 549 + number
        return '549'.$digits;
    }
}
