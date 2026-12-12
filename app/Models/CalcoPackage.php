<?php

namespace App\Models;

use App\Enums\CalcoPrintOutcome;
use App\Traits\HasPublicReference;
use Database\Factories\CalcoPackageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One ZIP of calco print files handed to one person: the frozen master
 * versions it carries, the code printed on its instructions and its own
 * SHA-256. The file goes once expires_at passes or the package is revoked;
 * the row stays so the code can still be verified.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $holder_label
 * @property string|null $path
 * @property string|null $sha256
 * @property int|null $bytes
 * @property string $terms_version
 * @property string|null $terms_ip
 * @property Carbon $expires_at
 * @property Carbon|null $purged_at
 * @property Carbon|null $revoked_at
 * @property int|null $revoked_by
 * @property string|null $revoke_reason
 * @property Carbon|null $followup_sent_at
 * @property Carbon|null $followup_answered_at
 * @property CalcoPrintOutcome|null $print_outcome
 * @property int|null $printed_quantity
 * @property string|null $placed_at
 * @property Carbon $created_at
 * @property-read User|null $user
 */
class CalcoPackage extends Model
{
    /** @use HasFactory<CalcoPackageFactory> */
    use HasFactory;

    use HasPublicReference;

    public const DISK = 'media-private';

    /**
     * Bumped whenever the terms text in calcos/_terms changes, so each
     * package records which wording was accepted.
     */
    public const TERMS_VERSION = '2026-11-26';

    protected $fillable = [
        'user_id',
        'holder_label',
        'path',
        'sha256',
        'bytes',
        'terms_version',
        'terms_ip',
        'expires_at',
        'purged_at',
        'revoked_at',
        'revoked_by',
        'revoke_reason',
        'followup_sent_at',
        'followup_answered_at',
        'print_outcome',
        'printed_quantity',
        'placed_at',
    ];

    protected function casts(): array
    {
        return [
            'bytes' => 'integer',
            'expires_at' => 'datetime',
            'purged_at' => 'datetime',
            'revoked_at' => 'datetime',
            'followup_sent_at' => 'datetime',
            'followup_answered_at' => 'datetime',
            'print_outcome' => CalcoPrintOutcome::class,
            'printed_quantity' => 'integer',
        ];
    }

    public static function referencePrefix(): string
    {
        return 'MisionMascotaCalco';
    }

    /**
     * The code as it is printed and typed: "MisionMascotaCalco-123".
     */
    public function code(): string
    {
        return static::referencePrefix().'-'.$this->getKey();
    }

    public function filename(): string
    {
        return $this->code().'.zip';
    }

    public static function directoryFor(int $id): string
    {
        return "calco-packages/{$id}";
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
    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    /**
     * @return BelongsToMany<CalcoModelVersion, $this>
     */
    public function versions(): BelongsToMany
    {
        return $this->belongsToMany(CalcoModelVersion::class, 'calco_package_version');
    }

    /**
     * @return HasMany<CalcoDownloadHit, $this>
     */
    public function hits(): HasMany
    {
        return $this->hasMany(CalcoDownloadHit::class);
    }

    /**
     * Packages whose file can still be downloaded.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeDownloadable(Builder $query): Builder
    {
        return $query->whereNull('revoked_at')->whereNull('purged_at')->whereNotNull('path')->where('expires_at', '>', now());
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isDownloadable(): bool
    {
        return ! $this->isRevoked() && $this->purged_at === null && $this->path !== null && $this->expires_at->isFuture();
    }

    /**
     * What the package carries, as one line: "Calco circular v2 · Calco rectangular v1".
     */
    public function contentsSummary(): string
    {
        return $this->versions->map(fn (CalcoModelVersion $version): string => $version->calcoModel->name.' '.$version->label())->implode(' · ');
    }

    public function verifyUrl(): string
    {
        return route('calcos.verify', ['code' => $this->code()]);
    }
}
