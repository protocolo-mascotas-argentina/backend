<?php

namespace App\Http\Controllers;

use App\Enums\QuickSightingFunnelStep;
use App\Enums\ReputationAction;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetSightseeing;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use App\Services\QuickSighting\SightingFunnel;
use App\Services\Reputation\ReputationGate;
use App\Settings\MatchingSettings;
use App\Utils\Enums\Gender;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\Request;

class PetSightseeingMatchController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        // ...
    }

    public function show(Request $request, PetSightseeing $petSightseeing, SightingFunnel $funnel)
    {
        $this->recordOpenedFromFollowup($request, $petSightseeing, $funnel);

        $petSightseeing->load(['lostPet.petable.tags', 'lostPet.petable.media', 'lostPet.location', 'seenPet.petable.tags', 'seenPet.petable.media', 'seenPet.location']);

        $lostPet = $petSightseeing->lostPet;
        $seenPet = $petSightseeing->seenPet;

        $seenZone = trim($seenPet->location?->friendly_area ?? '', ' ,');
        $breed = $lostPet->petable?->breed ?? '';

        $title = $seenZone
            ? "Ayudanos a retener a {$lostPet->pet_name}, posiblemente avistado por {$seenZone}"
            : "Ayudanos a retener a {$lostPet->pet_name}, posiblemente avistado en la calle";

        $genderPronoun = $lostPet->gender === Gender::FEMALE->value ? 'retenerla' : 'retenerlo';
        $petId = $lostPet->petable?->id;

        $descriptionParts = [];
        $descriptionParts[] = "{$lostPet->pet_name} (MMN{$petId}) fue posiblemente avistado en la calle y se necesita ayuda para retener y devolver a su familia.";
        $descriptionParts[] = "Contactanos si podés ayudar a la familia de {$lostPet->pet_name} para {$genderPronoun}.";
        if ($seenZone) {
            $descriptionParts[] = "Zona del avistaje: {$seenZone}.";
        }
        if ($breed) {
            $descriptionParts[] = "Raza: {$breed}.";
        }
        $descriptionParts[] = "Similitud: {$petSightseeing->match}%, a {$petSightseeing->distance} km de donde se perdió.";
        $description = implode(' ', $descriptionParts);

        $image = $lostPet->getThumbnailURL();

        $this->seoManager->apply($title, $image, $description);

        $lostPetImages = $this->collectPetImages($lostPet);
        $seenPetImages = $this->collectPetImages($seenPet);

        return view('sightseeings.show', [
            'petSightseeing' => $petSightseeing,
            'lostPet' => $lostPet,
            'seenPet' => $seenPet,
            'lostPetImages' => $lostPetImages,
            'seenPetImages' => $seenPetImages,
        ]);
    }

    public function index(Request $request)
    {
        $this->seoManager->apply('Seguimiento de animales avistados', asset('/storage/site/opengraph/seguimiento-avistajes.png'));

        $petSightseeings = PetSightseeing::with(['lostPet.petable', 'seenPet.petable', 'seenPet.location', 'seenPet.user.profile.media'])
            ->matchingAtLeast(app(MatchingSettings::class)->matchThreshold)
            ->where('votes_balance', '>=', 0)
            ->orderBy('score', 'desc')
            ->orderBy('distance', 'asc')
            ->orderBy('votes_balance', 'desc')
            ->orderBy('updated_at', 'desc')
            ->simplePaginate(20);

        return view('sightseeings.index', [
            'petSightseeings' => $petSightseeings,
        ]);
    }

    public function upvote(PetSightseeing $petSightseeing, Request $request, ReputationGate $reputation)
    {
        $user = auth()->user();

        if (is_null($user)) {
            return response()->json(['status' => 'NOK']);
        }

        if ($reputation->denies($user, ReputationAction::VoteMatch)) {
            return response()->json(['status' => 'NOK', 'message' => ReputationGate::BLOCKED_MESSAGE], 403);
        }

        $user->upVote($petSightseeing);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($petSightseeing)
            ->withProperties(['type' => 'info'])
            ->log('votó comparativa de avistaje');

        return response()->json(['status' => 'OK']);
    }

    public function downvote(PetSightseeing $petSightseeing, Request $request, ReputationGate $reputation)
    {
        $user = auth()->user();

        if (is_null($user)) {
            return response()->json(['status' => 'NOK']);
        }

        if ($reputation->denies($user, ReputationAction::VoteMatch)) {
            return response()->json(['status' => 'NOK', 'message' => ReputationGate::BLOCKED_MESSAGE], 403);
        }

        $user->downVote($petSightseeing);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($petSightseeing)
            ->withProperties(['type' => 'info'])
            ->log('descartó comparativa de avistaje');

        return response()->json(['status' => 'OK']);
    }

    /**
     * @return array<int, string>
     */
    private function collectPetImages(LostPet|FoundPet|SeenPet $post): array
    {
        $images = [];

        $mainUrl = $post->getPictureURL();
        if ($mainUrl) {
            $images[] = $mainUrl;
        }

        if ($post->petable) {
            foreach ($post->petable->publicPhotos() as $media) {
                $url = $media->getUrl();
                if ($url && ! in_array($url, $images)) {
                    $images[] = $url;
                }
            }
        }

        return $images;
    }

    /**
     * Counts the sighter opening one of their matches from the follow-up page;
     * the token must belong to the sighting behind this pair.
     */
    private function recordOpenedFromFollowup(Request $request, PetSightseeing $petSightseeing, SightingFunnel $funnel): void
    {
        $token = $request->query('avistaje');

        if (! is_string($token) || $token === '') {
            return;
        }

        $quickSightseeing = QuickSightseeing::query()
            ->where('linked_post_type', SeenPet::class)
            ->where('linked_post_id', $petSightseeing->seen_pet_id)
            ->whereHas('formSubmission', fn ($query) => $query->where('event_id', $token))
            ->first();

        if ($quickSightseeing !== null) {
            $funnel->record($quickSightseeing, QuickSightingFunnelStep::MatchOpened);
        }
    }
}
