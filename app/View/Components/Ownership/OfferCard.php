<?php

namespace App\View\Components\Ownership;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PostOwnershipOffer;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Ownership\PostOwnershipTransfer;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * On a case page, the account the team offered the post to sees the offer
 * and accepts or declines it.
 */
class OfferCard extends Component
{
    public ?PostOwnershipOffer $offer = null;

    public bool $keepsPreviousHolder = false;

    /**
     * The team reads the outcome of their own actions in their widget.
     */
    public bool $showFlash = false;

    public function __construct(public LostPet|FoundPet|SeenPet|null $post, ?User $viewer = null)
    {
        if ($post === null || ! $viewer instanceof User) {
            return;
        }

        $this->showFlash = ! $viewer->can('transfer post ownership')
            && (session()->has('ownership') || session()->has('ownership_error'));

        $this->offer = app(PostOwnershipTransfer::class)->pendingOfferTo($viewer, $post);
        $this->keepsPreviousHolder = $this->offer !== null
            && $this->offer->keep_previous_holder
            && $post->user_id !== null
            && ! $post instanceof SeenPet;
    }

    public function shouldRender(): bool
    {
        return $this->offer !== null || $this->showFlash;
    }

    public function render(): View|Closure|string
    {
        return view('components.ownership.offer-card');
    }
}
