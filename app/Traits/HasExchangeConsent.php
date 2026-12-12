<?php

namespace App\Traits;

use App\Services\Exchange\ExchangeChangeRecorder;
use App\Utils\Enums\Source;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * A pet post other search platforms may receive through MEIDAM-AR Intercambio.
 *
 * Consent is opt-out: a post is shared unless its owner said no, on the form or
 * later from the post. Imported posts are never shared, whatever the column
 * says: we hold no right to redistribute them.
 *
 * @property Carbon|null $exchange_opted_out_at
 */
trait HasExchangeConsent
{
    /**
     * Every save can change what partners see, so the changes feed follows it.
     */
    public static function bootHasExchangeConsent(): void
    {
        static::saved(fn (self $post) => app(ExchangeChangeRecorder::class)->record($post));
        static::deleted(fn (self $post) => app(ExchangeChangeRecorder::class)->record($post, deleted: true));
    }

    public function initializeHasExchangeConsent(): void
    {
        $this->mergeFillable(['exchange_opted_out_at']);
        $this->mergeCasts(['exchange_opted_out_at' => 'datetime']);
    }

    public function isSharedWithPartners(): bool
    {
        return $this->canBeSharedWithPartners() && $this->exchange_opted_out_at === null;
    }

    /**
     * Whether the owner gets a say at all: an imported post is never shared, so
     * offering them the choice would be a lie.
     */
    public function canBeSharedWithPartners(): bool
    {
        return ! ($this->source?->isExternal() ?? false);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeSharedWithPartners(Builder $query): Builder
    {
        return $query
            ->whereNull($query->qualifyColumn('exchange_opted_out_at'))
            ->where($query->qualifyColumn('source'), Source::Internal->value);
    }
}
