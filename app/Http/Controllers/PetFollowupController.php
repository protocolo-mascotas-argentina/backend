<?php

namespace App\Http\Controllers;

use App\Models\OutreachPlan;
use App\Models\PageHit;
use App\Models\Pet;
use App\Models\User;
use App\Services\Journey\BuildJourney;
use App\Services\Journey\JourneyAccess;
use App\Services\Journey\PresentJourney;
use App\Services\Journey\SyncJourneyProgress;
use App\Utils\SEO\SEOManager;
use App\Utils\WhatsApp\WhatsAppLinkGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class PetFollowupController extends Controller
{
    public function __construct(
        private SEOManager $seoManager,
        private WhatsAppLinkGenerator $whatsAppLinkGenerator,
        private JourneyAccess $journeyAccess,
        private BuildJourney $journeyBuilder,
        private SyncJourneyProgress $journeySync,
        private PresentJourney $journeyPresenter,
    ) {
        // ...
    }

    public function show(Pet $pet, Request $request)
    {
        $pet->load(['lostPet', 'foundPet', 'seenPet']);

        $comparisonsCount = $pet->getPostModel()?->comparisons()->count();

        activity()
            ->causedBy(auth()->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info'])
            ->log('visualizó el panel de seguimiento de mascota');

        $postModel = $pet->getPostModel();

        $title = ($postModel)?->getPostTitle();
        $image = ($postModel)?->getThumbnailURL();
        $link = route('pet.profile', $pet->id);

        $hitsCount = PageHit::where('identifier', "pet_profile_{$pet->id}")->count();

        $messagesCount = $pet?->lostPets?->messages()->count() +
                         $pet?->foundPets?->messages()->count() +
                         $pet?->seenPets?->messages()->count();

        $activities = Activity::where('subject_type', Pet::class)
            ->where('subject_id', $pet->id)
            ->get();

        $lastNews = $activities->first()->created_at->diffForHumans() ?? null;

        $this->seoManager->apply("Seguimiento de {$pet->name} MMN {$pet->id}", $image);

        $whatsAppLink = $this->whatsAppLinkGenerator->generateLink((string) config('biz.whatsapp_support_phone'), "{$link} Hola, los agendo para estar en contacto por mi caso. Gracias.");

        return view('pets.followup', [
            'title' => $title,
            'pet' => $pet,
            'hitsCount' => $hitsCount,
            'comparisonsCount' => $comparisonsCount,
            'messagesCount' => $messagesCount,
            'lastNews' => $lastNews,
            'whatsAppLink' => $whatsAppLink,
            'canGeneratePoster' => $this->canGeneratePoster($pet, $request->user(), $postModel),
            'outreachPlan' => OutreachPlan::where('pet_id', $pet->id)->first(),
            'journey' => $this->journeyFor($pet, $request),
            'aiPosterEnabled' => (bool) config('biz.poster_studio.ai_image_enabled', true),
        ]);
    }

    /**
     * The journey summary, only for the people who may act on it. The page
     * itself is public, so a stranger visiting a case must not create its
     * journey nor read what the family still has to do.
     *
     * @return array<string, mixed>|null
     */
    private function journeyFor(Pet $pet, Request $request): ?array
    {
        if (! $this->journeyAccess->ownsCase($request, $pet)) {
            return null;
        }

        $progress = $this->journeyBuilder->handle($pet);

        if ($progress === null) {
            return null;
        }

        $this->journeySync->handle($progress);

        return $this->journeyPresenter->handle($progress->fresh(['states.step'])->setRelation('pet', $pet));
    }

    /**
     * The one-click poster button is only offered to the case owner (or staff),
     * and only when the photo is usable.
     */
    private function canGeneratePoster(Pet $pet, ?User $user, ?Model $postModel): bool
    {
        if ($user === null || $postModel === null || $pet->hasInvalidPhoto()) {
            return false;
        }

        if ($user->can('system')) {
            return true;
        }

        return (int) $postModel->getAttribute('user_id') === (int) $user->id;
    }
}
