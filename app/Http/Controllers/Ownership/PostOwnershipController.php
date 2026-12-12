<?php

namespace App\Http\Controllers\Ownership;

use App\Http\Controllers\Controller;
use App\Http\Requests\TransferPostOwnershipRequest;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PostOwnershipOffer;
use App\Models\SeenPet;
use App\Services\Ownership\PostOwnershipTransfer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Traspaso" on a post page: the team offers the post to another account or
 * hands it over at once, and the recipient accepts or declines. Rules live in
 * {@see PostOwnershipTransfer}.
 */
class PostOwnershipController extends Controller
{
    public function __construct(private readonly PostOwnershipTransfer $transfer) {}

    public function store(TransferPostOwnershipRequest $request, Pet $pet): RedirectResponse
    {
        $post = $this->postOf($pet);
        $terms = $request->terms();
        $recipient = $this->transfer->findRecipient($request->string('recipient')->toString());
        $blocker = $this->transfer->recipientBlocker($post, $recipient, $terms->ignoreLostPostLimit);

        if ($blocker !== null) {
            return $this->backToStaffTools($pet)->withInput()->with('ownership_error', $blocker);
        }

        if ($request->boolean('transfer_now')) {
            $this->transfer->transferNow($request->user(), $post, $recipient, $terms);

            return $this->backToStaffTools($pet)->with('ownership', "El aviso pasó a {$recipient->name}.");
        }

        $this->transfer->offer($request->user(), $post, $recipient, $terms);

        return $this->backToStaffTools($pet)->with('ownership', "Le ofrecimos el aviso a {$recipient->name}. Tiene ".PostOwnershipTransfer::OFFER_DAYS.' días para aceptarlo.');
    }

    public function cancel(Request $request, Pet $pet, PostOwnershipOffer $offer): RedirectResponse
    {
        abort_unless($this->belongsTo($offer, $this->postOf($pet)), 404);

        $this->transfer->cancel($request->user(), $offer);

        return $this->backToStaffTools($pet)->with('ownership', 'Retiramos la oferta.');
    }

    public function accept(Request $request, Pet $pet, PostOwnershipOffer $offer): RedirectResponse
    {
        abort_unless($this->belongsTo($offer, $this->postOf($pet)), 404);

        $blocker = $this->transfer->acceptBlocker($offer, $request->user());

        if ($blocker !== null) {
            return $this->back($pet)->with('ownership_error', $blocker);
        }

        $this->transfer->accept($offer, $request->user());

        return redirect()->route('pet.profile', $pet)->with('ownership', 'Listo, el aviso ya está a tu cargo.');
    }

    public function decline(Request $request, Pet $pet, PostOwnershipOffer $offer): RedirectResponse
    {
        abort_unless($this->belongsTo($offer, $this->postOf($pet)), 404);

        $this->transfer->decline($offer, $request->user());

        return redirect()->route('pet.profile', $pet)->with('ownership', 'Listo, rechazaste la oferta.');
    }

    private function postOf(Pet $pet): LostPet|FoundPet|SeenPet
    {
        $post = $pet->getCasePost();

        abort_if($post === null, 404);

        return $post;
    }

    private function belongsTo(PostOwnershipOffer $offer, LostPet|FoundPet|SeenPet $post): bool
    {
        return $offer->post_type === $post->getMorphClass() && (int) $offer->post_id === (int) $post->getKey();
    }

    private function back(Pet $pet): RedirectResponse
    {
        return redirect()->to(route('pet.profile', $pet).'#traspaso');
    }

    private function backToStaffTools(Pet $pet): RedirectResponse
    {
        return redirect()->to(route('pet.profile', $pet).'#traspaso-equipo');
    }
}
