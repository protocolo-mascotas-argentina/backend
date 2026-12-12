<?php

namespace App\Http\Controllers;

use App\Enums\ReputationAction;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\PetComparison;
use App\Models\ReviewList;
use App\Services\Community\FacePile;
use App\Services\Comparison\ComparisonThumbnail;
use App\Services\Comparison\ComparisonTraits;
use App\Services\MatchCase\MatchCaseGate;
use App\Services\Reputation\ReputationGate;
use App\Settings\MatchingSettings;
use App\Utils\Enums\MatchCaseState;
use App\Utils\Enums\PostStatus;
use App\Utils\SEO\SEOManager;
use App\Utils\WhatsApp\WhatsAppLinkGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PetMatchController extends Controller
{
    public function __construct(
        private SEOManager $seoManager,
        private WhatsAppLinkGenerator $whatsAppLinkGenerator,
        private MatchCaseGate $matchCaseGate,
        private ComparisonTraits $comparisonTraits,
        private ComparisonThumbnail $comparisonThumbnail,
        private FacePile $facePile,
    ) {
        // ...
    }

    public function show(PetComparison $petComparison)
    {
        $petComparison->load(['lostPet.petable', 'foundPet.petable', 'counterpartPhotoSimilarities']);

        $this->seoManager->apply(
            "Comparativa {$petComparison->lostPet->pet_name} perdido vs encontrado {$petComparison->foundPet->pet_name}",
            $this->comparisonThumbnail->url($petComparison),
            $this->shareDescription($petComparison),
        );

        $url = route('pet.matches.show', $petComparison);
        $whatsAppLink = $this->whatsAppLinkGenerator->generateLink((string) config('biz.whatsapp_support_phone'), "Hola. Quiero consultar por este informe de compatibilidad en Misión Mascota. Gracias. {$url}");

        $matchCase = MatchCase::where('pet_comparison_id', $petComparison->id)->first();
        $user = auth()->user();
        $traits = $this->comparisonTraits->rows($petComparison);
        $coatColors = $this->comparisonTraits->coatColors($petComparison);

        return view('matches.show', [
            'petComparison' => $petComparison,
            'lostPet' => $petComparison->lostPet,
            'foundPet' => $petComparison->foundPet,
            'whatsAppLink' => $whatsAppLink,
            'matchCase' => $matchCase,
            'traits' => $traits,
            'traitsSummary' => $this->traitsSummary([...$traits, $coatColors]),
            'similarityLabel' => $this->similarityLabel($petComparison),
            'lostPhotos' => $this->photos($petComparison->lostPet),
            'foundPhotos' => $this->photos($petComparison->foundPet),
            'coatColors' => $coatColors,
            'streetDays' => $petComparison->streetDays(),
            'currentStep' => $this->currentStep($matchCase),
            'isAuth' => $user !== null,
            'shareUrl' => $url,
            'shareWhatsAppLink' => 'https://wa.me/?text='.rawurlencode($this->shareDescription($petComparison).' '.$url),
            'voterFaces' => $this->facePile->voters($petComparison, $user, excludeViewer: true),
            'votersCount' => $petComparison->voters()->count(),
            'comments' => $petComparison->comments()->with('commentator')->latest('id')->get(),
            'currentVote' => match (true) {
                $petComparison->isUpVotedBy($user) => 'up',
                $petComparison->isDownVotedBy($user) => 'down',
                default => null,
            },
        ]);
    }

    /**
     * What a chat app shows under the picture when the link is passed to the
     * family that is searching and to whoever has the pet in transit. It leaves
     * the score out: a number in a preview is read as a verdict on a pair the
     * reader is being asked to judge for themselves.
     */
    private function shareDescription(PetComparison $petComparison): string
    {
        $name = $petComparison->lostPet?->pet_name ?: 'Una mascota perdida';
        $facts = [];

        if ($petComparison->distance !== null) {
            $facts[] = $petComparison->distance.' km de distancia';
        }

        if ($petComparison->streetDays() > 0) {
            $facts[] = $petComparison->streetDays().' días en la calle';
        }

        $context = $facts === [] ? '' : implode(', ', $facts).'. ';

        return "¿{$name} es la mascota que alguien encontró? ".$context.'Mirá las dos fotos y ayudanos a decidir.';
    }

    /**
     * Every photo of a post, so the two sides can be compared with the angle
     * that actually shows the same thing, and not only with the cover picture.
     *
     * @return array<int, string>
     */
    private function photos(LostPet|FoundPet|null $post): array
    {
        if ($post === null) {
            return [];
        }

        $gallery = $post->getGalleryURLs('optimized');

        return $gallery !== [] ? $gallery : array_filter([$post->getPictureURL()]);
    }

    /**
     * The score in words: a bare percentage reads as a probability, when it is
     * only how much the published data overlaps.
     */
    private function similarityLabel(PetComparison $petComparison): string
    {
        return $petComparison->match >= app(MatchingSettings::class)->matchThreshold
            ? 'Muy parecidas'
            : 'Parecidas';
    }

    /**
     * How many traits coincide, out of the ones both posts actually declare.
     *
     * @param  array<int, array{status: string}>  $rows
     * @return array{matching: int, known: int}
     */
    private function traitsSummary(array $rows): array
    {
        $known = array_filter($rows, fn (array $row): bool => $row['status'] !== ComparisonTraits::UNKNOWN);

        return [
            'matching' => count(array_filter($known, fn (array $row): bool => $row['status'] === ComparisonTraits::MATCH)),
            'known' => count($known),
        ];
    }

    /**
     * How far this coincidence got: detected, backed by the community, opened
     * as a case with both families, resolved.
     */
    private function currentStep(?MatchCase $matchCase): int
    {
        if (! $matchCase instanceof MatchCase) {
            return 2;
        }

        return $matchCase->isOpen() ? 3 : 4;
    }

    /**
     * The coincidences the public list is built from: similar enough to be
     * worth a look, and not voted down by the community.
     *
     * @return Builder<PetComparison>
     */
    private function publishedComparisons(): Builder
    {
        return PetComparison::query()
            ->matchingAtLeast(app(MatchingSettings::class)->matchThreshold)
            ->where('votes_balance', '>=', 0);
    }

    public function index(Request $request)
    {
        $this->seoManager->apply(
            'Posibles Coincidencias entre Mascotas Perdidas y Encontradas',
            asset('/storage/site/opengraph/similitudes.png'),
            'Ayudá a encontrar mascotas perdidas en Argentina. Revisá posibles coincidencias entre mascotas perdidas, encontradas y avistadas, compará sus fotos y características, y votá para confirmar o descartar cada caso.'
        );

        $petComparisons = $this->publishedComparisons()
            ->with(['lostPet.petable', 'foundPet.petable', 'matchCase', 'counterpartPhotoSimilarities'])
            ->orderBy('score', 'desc')
            ->orderBy('distance', 'asc')
            ->orderBy('votes_balance', 'desc')
            ->orderBy('updated_at', 'desc')
            ->simplePaginate(20);

        return view('matches.index', [
            'petComparisons' => $petComparisons,
            'awaitingVotes' => auth()->check() && $petComparisons->onFirstPage() ? $this->awaitingVotes() : collect(),
            'totalComparisons' => $this->publishedComparisons()->count(),
            'openCases' => MatchCase::whereIn('state', MatchCaseState::openCases())->count(),
            'openReviewLists' => ReviewList::query()
                ->openForVotes()
                ->with(['focusPet.lostPet', 'focusPet.foundPet', 'focusPet.seenPet'])
                ->withCount('entries')
                ->orderBy('expires_at')
                ->limit(8)
                ->get(),
        ]);
    }

    /**
     * Strong pairs between two live posts that nobody voted on yet. One vote
     * from outside lets the two families see each other's contact details,
     * so these go first for the people who come to help.
     *
     * @return Collection<int, PetComparison>
     */
    private function awaitingVotes(): Collection
    {
        $active = PostStatus::ACTIVE->value;

        return $this->publishedComparisons()
            ->whereNull('owner_dismissed_at')
            ->whereDoesntHave('voters')
            ->whereHas('lostPet', fn ($query) => $query->where('status', $active))
            ->whereHas('foundPet', fn ($query) => $query->where('status', $active))
            ->with(['lostPet.petable', 'foundPet.petable', 'matchCase', 'counterpartPhotoSimilarities'])
            ->latest()
            ->limit(4)
            ->get();
    }

    public function upvote(PetComparison $petComparison, Request $request, ReputationGate $reputation)
    {
        $user = auth()->user();

        if (is_null($user)) {
            return response()->json(['status' => 'NOK']);
        }

        if ($reputation->denies($user, ReputationAction::VoteMatch)) {
            return response()->json(['status' => 'NOK', 'message' => ReputationGate::BLOCKED_MESSAGE], 403);
        }

        $user->upVote($petComparison);

        $petComparison->refresh();

        $this->matchCaseGate->promoteIfEligible($petComparison);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($petComparison)
            ->withProperties(['type' => 'info'])
            ->log('votó comparativa');

        return response()->json(['status' => 'OK']);
    }

    public function downvote(PetComparison $petComparison, Request $request, ReputationGate $reputation)
    {
        $user = auth()->user();

        if (is_null($user)) {
            return response()->json(['status' => 'NOK']);
        }

        if ($reputation->denies($user, ReputationAction::VoteMatch)) {
            return response()->json(['status' => 'NOK', 'message' => ReputationGate::BLOCKED_MESSAGE], 403);
        }

        $user->downVote($petComparison);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($petComparison)
            ->withProperties(['type' => 'info'])
            ->log('descartó comparativa');

        return response()->json(['status' => 'OK']);
    }
}
