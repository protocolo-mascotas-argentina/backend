<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

/**
 * Human readable reference for records people quote back to us: over the phone,
 * on a poster, in a WhatsApp message or in a support email. It is derived from
 * the primary key, so there is nothing to generate, store or backfill.
 *
 * The prefix follows the MMN family already used for pet cases:
 * MMN (mascota), MMS (similitud perdido↔encontrado),
 * MMA (similitud perdido↔avistado), MMC (caso de coincidencia).
 */
trait HasPublicReference
{
    /**
     * The letters that head the reference. Models override it.
     */
    public static function referencePrefix(): string
    {
        return 'MM';
    }

    /**
     * The reference as we display it: "MMC 217".
     */
    public function reference(): string
    {
        return static::referencePrefix().' '.$this->getKey();
    }

    /**
     * The reference without the separator, for urls, filenames and search boxes.
     */
    public function referenceCompact(): string
    {
        return static::referencePrefix().$this->getKey();
    }

    /**
     * Read back a reference the user typed or pasted. Accepts "MMC 217",
     * "mmc-217", "MMC217" and a bare "217".
     */
    public static function parseReference(?string $input): ?int
    {
        $prefix = preg_quote(static::referencePrefix(), '/');

        if (! preg_match('/^\s*(?:'.$prefix.')?[\s\-#]*(\d+)\s*$/i', (string) $input, $matches)) {
            return null;
        }

        return (int) $matches[1];
    }

    /**
     * Whether the input carries this model's prefix explicitly, which is what
     * tells "MMC 217" apart from "MMS 217" in a shared search box.
     */
    public static function isReference(?string $input): bool
    {
        $prefix = preg_quote(static::referencePrefix(), '/');

        return (bool) preg_match('/^\s*'.$prefix.'[\s\-#]*\d+\s*$/i', (string) $input);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWhereReference(Builder $query, ?string $input): Builder
    {
        $id = static::parseReference($input);

        return $query->where($this->getQualifiedKeyName(), $id ?? 0);
    }
}
