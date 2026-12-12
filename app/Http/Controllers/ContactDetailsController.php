<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactDetailsRequest;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\ContactUnlock\ContactUnlocker;
use App\Services\ContactUnlock\ContactUnlockGate;
use App\Utils\WhatsApp\WhatsAppLinkGenerator;
use App\Utils\WhatsApp\WhatsappNumber;
use Illuminate\Http\JsonResponse;

class ContactDetailsController extends Controller
{
    public function __construct(
        private readonly ContactUnlockGate $gate,
        private readonly ContactUnlocker $unlocker,
    ) {}

    public function getContactDetails(Pet $pet, ContactDetailsRequest $request): JsonResponse
    {
        $reason = strip_tags((string) $request->validated('reason'));
        $post = $pet->getPostModel();
        $user = $request->user();

        if (! $post instanceof LostPet && ! $post instanceof FoundPet && ! $post instanceof SeenPet) {
            return response()->json(['success' => false], 404);
        }

        if ($post->shouldDisplayContactInfo()) {
            activity()
                ->causedBy($user)
                ->performedOn($pet)
                ->withProperties(['type' => 'info', 'reason' => $reason])
                ->log('visualizó datos de contacto');

            return $this->contactResponse($post->contact, false);
        }

        $pair = $user === null ? null : $this->gate->pairFor($user, $post);
        $contact = $pair === null ? null : $this->unlocker->reveal($user, $pair);

        if ($contact !== null) {
            return $this->contactResponse($contact, true);
        }

        activity()
            ->causedBy($user)
            ->performedOn($pet)
            ->withProperties(['type' => 'warn', 'reason' => $reason])
            ->log('denegó datos de contacto por falta de permisos');

        return response()->json(['success' => false], 403);
    }

    private function contactResponse(?Contact $contact, bool $byMatch): JsonResponse
    {
        $whatsapp = WhatsappNumber::from($contact?->mobile);

        return response()->json([
            'success' => true,
            'by_match' => $byMatch,
            'firstname' => $contact?->firstname,
            'mobile' => $contact?->mobile,
            'email' => $contact?->email,
            'instagram' => $contact?->instagram,
            'instagram_url' => $contact?->getInstagramUrl(),
            'whatsapp_url' => $whatsapp === '' ? null : (new WhatsAppLinkGenerator)->generateLink($whatsapp),
        ]);
    }
}
