<?php

namespace App\View\Components\ContactUnlock;

use App\Enums\ContactUnlockVerdict;
use App\Models\ExchangeInboundCase;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Services\ContactUnlock\ContactUnlockGate;
use App\Services\ContactUnlock\ContactUnlockPair;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * "You have a match with this post": offered to a family on the other side's
 * post page or on the pair's comparison page. One click shows the contact
 * details; until the community backs the match it says what is missing.
 */
class Card extends Component
{
    public ?ContactUnlockPair $unlockPair = null;

    public ?ContactUnlockVerdict $verdict = null;

    public bool $alreadyUnlocked = false;

    public bool $vouchedBySighter = false;

    /**
     * A match with a case a partner platform publishes: its finder is reached
     * there, never through us.
     */
    public ?ExchangeInboundCase $partnerCase = null;

    public function __construct(
        ContactUnlockGate $gate,
        public LostPet|FoundPet|SeenPet|null $post = null,
        public PetComparison|PetSightseeing|null $pair = null,
    ) {
        $user = auth()->user();

        if ($user === null) {
            return;
        }

        if ($pair !== null) {
            $this->unlockPair = $gate->pairOf($user, $pair);
        } elseif ($post !== null && ! $post->shouldDisplayContactInfo()) {
            $this->unlockPair = $gate->pairFor($user, $post);
        }

        if ($this->unlockPair === null) {
            return;
        }

        if ($this->unlockPair->targetPost instanceof FoundPet && $this->unlockPair->targetPost->isPartnerCase()) {
            $this->partnerCase = $this->unlockPair->targetPost->inboundCase?->loadMissing('partner');

            return;
        }

        $this->verdict = $gate->verdict($user, $this->unlockPair);
        $this->alreadyUnlocked = $gate->hasUnlocked($user, $this->unlockPair->targetPost);
        $this->vouchedBySighter = $gate->isVouchedBySighter($this->unlockPair->pair);
    }

    public function shouldRender(): bool
    {
        if ($this->partnerCase !== null) {
            return true;
        }

        return $this->verdict !== null
            && $this->verdict !== ContactUnlockVerdict::Withheld
            && $this->unlockPair->viewerPost->petable !== null
            && $this->unlockPair->targetPost->petable !== null;
    }

    public function pairUrl(): string
    {
        $pair = $this->unlockPair->pair;

        return $pair instanceof PetComparison
            ? route('pet.matches.show', $pair)
            : route('pet.sightseeings.show', $pair);
    }

    public function render(): View|Closure|string
    {
        return view($this->partnerCase !== null ? 'components.contact-unlock.partner-card' : 'components.contact-unlock.card');
    }
}
