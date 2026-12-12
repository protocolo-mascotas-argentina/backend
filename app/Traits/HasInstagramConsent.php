<?php

namespace App\Traits;

use App\Utils\Enums\Source;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * A pet post we may publish on our own Instagram account.
 *
 * Publishing the case is opt-out: the post is already public on the site, so
 * it may go out unless the family said no. Naming the family's own Instagram
 * account (in the caption, as a tag or as a collaborator) is opt-in. Imported
 * posts never go out: we hold no right to redistribute them.
 *
 * @property Carbon|null $instagram_opted_out_at
 * @property Carbon|null $instagram_mention_consented_at
 */
trait HasInstagramConsent
{
    public function initializeHasInstagramConsent(): void
    {
        $this->mergeFillable(['instagram_opted_out_at', 'instagram_mention_consented_at']);
        $this->mergeCasts(['instagram_opted_out_at' => 'datetime', 'instagram_mention_consented_at' => 'datetime']);
    }

    /**
     * Whether the family gets a say at all: an imported post never goes out.
     */
    public function canBeOnInstagram(): bool
    {
        return ! ($this->source?->isExternal() ?? false);
    }

    public function allowsInstagram(): bool
    {
        return $this->canBeOnInstagram() && $this->instagram_opted_out_at === null;
    }

    public function allowsInstagramMention(): bool
    {
        return $this->allowsInstagram() && $this->instagram_mention_consented_at !== null;
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAllowingInstagram(Builder $query): Builder
    {
        return $query
            ->whereNull($query->qualifyColumn('instagram_opted_out_at'))
            ->where($query->qualifyColumn('source'), Source::Internal->value);
    }
}
