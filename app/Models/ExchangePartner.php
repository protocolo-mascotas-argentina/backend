<?php

namespace App\Models;

use App\Enums\ExchangePartnerStatus;
use Database\Factories\ExchangePartnerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

/**
 * A platform exchanging cases with us through MEIDAM-AR Intercambio. Its keys
 * are Sanctum tokens issued to the partner itself, carrying the abilities an
 * admin granted on approval.
 *
 * @property int $id
 * @property string $name
 * @property string $publisher
 * @property string $contact_email
 * @property string $purpose
 * @property ExchangePartnerStatus $status
 * @property list<string>|null $abilities
 * @property bool $auto_publish
 * @property Carbon|null $write_terms_accepted_at
 * @property string|null $outbound_base_url
 * @property string|null $outbound_key
 */
class ExchangePartner extends Model
{
    /** @use HasFactory<ExchangePartnerFactory> */
    use HasApiTokens, HasFactory;

    /**
     * Every permission the protocol defines.
     *
     * @var list<string>
     */
    public const array ABILITIES = ['cases:read', 'search', 'matches:write', self::CASES_WRITE];

    /**
     * Optional in the protocol: pushing found cases for us to publish.
     */
    public const string CASES_WRITE = 'cases:write';

    protected $hidden = ['outbound_key'];

    protected $fillable = [
        'user_id',
        'name',
        'publisher',
        'contact_email',
        'purpose',
        'status',
        'abilities',
        'auto_publish',
        'outbound_base_url',
        'outbound_key',
        'terms_accepted_at',
        'write_terms_accepted_at',
        'approved_at',
        'approved_by',
        'paused_at',
        'revoked_at',
        'last_used_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ExchangePartnerStatus::class,
            'abilities' => 'array',
            'auto_publish' => 'boolean',
            'outbound_key' => 'encrypted',
            'write_terms_accepted_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'approved_at' => 'datetime',
            'paused_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return HasMany<ExchangeInboundCase, $this>
     */
    public function inboundCases(): HasMany
    {
        return $this->hasMany(ExchangeInboundCase::class);
    }

    /**
     * Whether it was granted pushing found cases.
     */
    public function canPush(): bool
    {
        return in_array(self::CASES_WRITE, $this->abilities ?? [], true);
    }

    /**
     * Pushing also needs its developer to accept the publishing terms.
     */
    public function needsWriteTerms(): bool
    {
        return $this->canPush() && $this->write_terms_accepted_at === null;
    }

    /**
     * Whether we can tell it about verified coincidences.
     */
    public function acceptsOutboundMatches(): bool
    {
        return filled($this->outbound_base_url) && filled($this->outbound_key);
    }

    public function isActive(): bool
    {
        return $this->status === ExchangePartnerStatus::Active;
    }

    public function isPending(): bool
    {
        return $this->status === ExchangePartnerStatus::Pending;
    }

    /**
     * Replace every key with a fresh one carrying the granted abilities. The
     * plain text is returned once and never stored.
     */
    public function issueKey(): string
    {
        $this->tokens()->delete();

        return $this->createToken('meidam', $this->abilities ?? [])->plainTextToken;
    }
}
