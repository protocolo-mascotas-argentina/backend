<?php

namespace App\Models;

use App\Enums\ExchangeInboundStatus;
use App\Traits\HasPublicReference;
use Database\Factories\ExchangeInboundCaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A found case a partner platform pushed to us (MEIDAM-AR Intercambio,
 * cases:write), quoted as MMP ("plataforma") in the receipt and to our
 * moderators. Once published it is backed by a {@see FoundPet} with
 * source PARTNER, owned by the partner import bot; contact stays at origin_url.
 *
 * @property int $id
 * @property int $exchange_partner_id
 * @property string $origin_id
 * @property string $origin_url
 * @property ExchangeInboundStatus $status
 * @property string|null $reason
 * @property array<string, mixed> $document
 * @property string|null $photos_fingerprint
 * @property string|null $event_id
 * @property int|null $found_pet_id
 * @property int|null $duplicate_of_id
 * @property int $pushes
 * @property Carbon|null $last_pushed_at
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $hidden_at
 * @property string|null $hidden_from_status
 * @property Carbon|null $updated_at
 * @property-read ExchangePartner $partner
 * @property-read FoundPet|null $foundPet
 */
class ExchangeInboundCase extends Model
{
    /** @use HasFactory<ExchangeInboundCaseFactory> */
    use HasFactory, HasPublicReference;

    protected $fillable = [
        'exchange_partner_id',
        'origin_id',
        'origin_url',
        'status',
        'reason',
        'document',
        'photos_fingerprint',
        'event_id',
        'found_pet_id',
        'duplicate_of_id',
        'pushes',
        'last_pushed_at',
        'reviewed_at',
        'reviewed_by',
        'hidden_at',
        'hidden_from_status',
    ];

    protected function casts(): array
    {
        return [
            'status' => ExchangeInboundStatus::class,
            'document' => 'array',
            'pushes' => 'integer',
            'last_pushed_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'hidden_at' => 'datetime',
        ];
    }

    public static function referencePrefix(): string
    {
        return 'MMP';
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(ExchangePartner::class, 'exchange_partner_id');
    }

    public function foundPet(): BelongsTo
    {
        return $this->belongsTo(FoundPet::class);
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(FoundPet::class, 'duplicate_of_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function payloads(): HasMany
    {
        return $this->hasMany(ExchangeInboundPayload::class);
    }

    public function outboundMatches(): HasMany
    {
        return $this->hasMany(ExchangeOutboundMatch::class);
    }

    /**
     * @return array{publisher: string, id: string, url: string}
     */
    public function origin(): array
    {
        return [
            'publisher' => $this->partner->publisher,
            'id' => $this->origin_id,
            'url' => $this->origin_url,
        ];
    }

    /**
     * The pet traits as the partner sent them, MEIDAM-AR field names.
     *
     * @return array<string, mixed>
     */
    public function petDocument(): array
    {
        return (array) ($this->document['pet'] ?? []);
    }

    /**
     * @return array<string, mixed>
     */
    public function caseDocument(): array
    {
        return (array) ($this->document['found_pet'] ?? []);
    }

    /**
     * Photo urls as sent, in order.
     *
     * @return list<string>
     */
    public function photoUrls(): array
    {
        return array_values(array_filter(array_map(
            fn (mixed $photo): ?string => is_array($photo) && is_string($photo['url'] ?? null) ? $photo['url'] : null,
            (array) ($this->petDocument()['photos'] ?? []),
        )));
    }

    public function isLive(): bool
    {
        return $this->status === ExchangeInboundStatus::Published && $this->hidden_at === null;
    }
}
