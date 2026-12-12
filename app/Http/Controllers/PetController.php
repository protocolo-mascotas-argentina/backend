<?php

namespace App\Http\Controllers;

use App\Actions\BuildPetStructuredData;
use App\Enums\PetPostAbility;
use App\Models\FoundPet;
use App\Models\Link;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\ReunitedPet;
use App\Models\SeenPet;
use App\Services\Community\CaseHelpers;
use App\Services\Community\FacePile;
use App\Services\Dashboard\PostVisitors;
use App\Services\HuellarPetPatchService;
use App\Services\Media\MediaGate;
use App\Services\PageHits\PageHitTracker;
use App\Utils\Enums\PostStatus;
use App\Utils\SEO\SEOManager;
use App\Utils\WhatsApp\WhatsAppLinkGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Spatie\Tags\Tag;

class PetController extends Controller
{
    public function __construct(
        private SEOManager $seoManager,
        private PageHitTracker $pageHitTracker,
        private WhatsAppLinkGenerator $whatsAppLinkGenerator,
        private HuellarPetPatchService $huellarPetPatchService,
        private BuildPetStructuredData $buildPetStructuredData
    ) {
        // ...
    }

    public function show(Pet $pet, Request $request)
    {
        $pet->load(['lostPet.activeGatherings', 'foundPet.activeGatherings', 'seenPet', 'comments.commentator.profile.media']);

        $reunited = $pet?->lostPet?->status === PostStatus::REUNITED->value ||
                    $pet?->foundPet?->status === PostStatus::REUNITED->value ||
                    $pet?->seenPet?->status === PostStatus::REUNITED->value;

        $allLinks = $pet->getPostModel()?->links ?? collect();
        $canManageLinks = $request->user()?->can('create', [Link::class, $pet]) ?? false;
        $canRepairLinks = $request->user()?->can('system') ?? false;

        // Only verified links reach the public; the case owner and staff also see
        // what is still waiting for review so they can fix or drop it.
        $links = $allLinks->filter(fn (Link $link) => $link->isPublished())->values();
        $pendingLinks = $canManageLinks
            ? $allLinks->reject(fn (Link $link) => $link->isPublished())->values()
            : collect();

        $comparisonsCount = $pet->getPostModel()?->comparisons()->count();

        $user = auth()->user();

        if (! is_null($user)) {
            activity(PostVisitors::LOG_NAME)
                ->causedBy($user)
                ->performedOn($pet)
                ->withProperties(['type' => 'info'])
                ->log(PostVisitors::DESCRIPTION);
        }

        $postModel = $pet->getCasePost();

        abort_unless($postModel, 404);

        $reunitedPet = $reunited ? $this->resolveReunitedPet($postModel) : null;

        $postStatus = $postModel->status;

        $canReportReunion = $pet->canReportReunionBy($user);

        $title = ($postModel)?->getPostTitle();
        $image = ($postModel)?->getThumbnailURL();
        $background = ($postModel)?->background;

        // Only staff who may retag a pet pay for the vocabulary lookup that
        // feeds the editor's suggestions.
        $canEditTags = $user?->can('update pet tags') ?? false;

        // The editor saves the whole list, so it must start from every tag or
        // a save would drop the accessory tags it was never shown.
        $tags = $canEditTags
            ? $pet->tags->pluck('name')->toArray()
            : $pet->visibleTagNames($user);
        $tagSuggestions = $canEditTags
            // Mapped rather than plucked: the name column holds spatie's JSON
            // translations, so the value has to come from the accessor.
            ? Tag::query()->get()->map(fn (Tag $tag): string => $tag->name)->sort()->values()->all()
            : [];

        $messageThreads = $postModel->conversations()
            ->whereHas('messages')
            ->with(['latestMessage.user', 'starter', 'participants'])
            ->latest('last_message_at')
            ->get();
        $messagesCount = $messageThreads->count();

        $this->pageHitTracker->hit("pet_profile_{$pet->id}");

        $this->seoManager->apply($postModel->seoTitle(), $image, $postModel->seoDescription());

        $expiresAt = $postModel?->expires_at;
        $expiresCountDown = $expiresAt?->diffInDays(null, false) ?? -30;

        $mobile = ($postModel)?->contact?->getFormattedMobile() ?? '';
        $contactName = ($postModel)?->contact?->firstname ?? 'el contacto';
        $postLink = route('pet.profile', $pet);

        $whatsAppLink = $this->whatsAppLinkGenerator->generateLink((string) config('biz.whatsapp_support_phone'), "Contacto por el caso MMN{$pet->id}");
        $whatsAppLinkExt = $this->whatsAppLinkGenerator->generateLink($mobile, "Hola {$contactName}, te contacto por el aviso de {$pet->name} (MMN{$pet->id}) en Misión Mascota. {$postLink}");

        $activities = Activity::with('causer')
            ->where('subject_type', Pet::class)
            ->where('subject_id', $pet->id)
            ->latest()
            ->take(10)
            ->get();

        if ($expiresCountDown > 90 && ! optional($user)->can('view expired pets')) {
            return view('pets.expired', [
                'title' => $title,
                'pet' => $pet,
                'comparisonsCount' => $comparisonsCount,
                'messageThreads' => $messageThreads,
                'messagesCount' => $messagesCount,
                'expiresAt' => $expiresAt,
                'expiresCountDown' => $expiresCountDown,
                'whatsAppLink' => $whatsAppLink,
                'postStatus' => $postStatus,
                'canReportReunion' => $canReportReunion,
            ]);
        }

        $images = $pet->visiblePhotos($user);

        // Load linked quick sightseeings for lost pets
        $quickSightseeings = collect();
        if ($pet->lostPet) {
            $quickSightseeings = $pet->lostPet->quickSightseeings()
                ->whereNotNull('gps_latitude')
                ->whereNotNull('gps_longitude')
                ->orderBy('seen_at', 'desc')
                ->get();
        }

        $seenMatches = $pet->seenPet?->sightseeings()
            ->with([
                'lostPet.petable.media',
                'seenPet.petable.media',
                'seenPet.location',
                'seenPet.user.profile',
            ])
            ->get() ?? collect();

        $postType = $pet->lostPet ? 'lost' : ($pet->foundPet ? 'found' : 'seen');
        $huellarPatches = $this->huellarPetPatchService->listAvailablePatches();

        $isOwner = ! is_null($user) && collect([$pet->lostPet, $pet->foundPet, $pet->seenPet])
            ->filter()
            ->contains(fn (LostPet|FoundPet|SeenPet $post): bool => $user->can(PetPostAbility::Manage, $post));

        $ownerToolsCount = 0;
        if ($pet->lostPet) {
            $ownerToolsCount += 2;
        }
        if (! is_null($user) && $user->can('reposition post')) {
            $ownerToolsCount++;
        }

        // AI poster gallery ("Carteles") is private: only the case owner and staff can see it.
        $canViewPosters = $isOwner || (bool) $user?->can('system');
        $mediaGate = app(MediaGate::class);
        $posterImages = $canViewPosters
            ? $pet->getMedia('posters')->sortByDesc('created_at')->map(fn ($media) => [
                'id' => $media->id,
                'name' => $media->name,
                'square' => $mediaGate->url($media),
                'thumb' => $mediaGate->url($media, 'thumb'),
                'story' => $media->getCustomProperty('story_url')
                    ?: ($media->getCustomProperty('vertical_path')
                        ? Storage::disk((string) $media->getCustomProperty('disk', 'public'))->url($media->getCustomProperty('vertical_path'))
                        : null),
            ])->values()
            : collect();

        return view('pets.v2.show', [
            'title' => $title,
            'pet' => $pet,
            'tags' => $tags,
            'canEditTags' => $canEditTags,
            'tagSuggestions' => $tagSuggestions,
            'reunited' => $reunited,
            'reunitedPet' => $reunitedPet,
            'links' => $links,
            'instagramPost' => $pet->instagramPosts()->linkable()->latest('published_at')->first(),
            'pendingLinks' => $pendingLinks,
            'canManageLinks' => $canManageLinks,
            'canRepairLinks' => $canRepairLinks,
            'maxLinks' => (int) config('links.max_per_post', 6),
            'comparisonsCount' => $comparisonsCount,
            'background' => $background,
            'messageThreads' => $messageThreads,
            'messagesCount' => $messagesCount,
            'expiresAt' => $expiresAt,
            'expiresCountDown' => $expiresCountDown,
            'whatsAppLink' => $whatsAppLink,
            'whatsAppLinkExt' => $whatsAppLinkExt,
            'activities' => $activities,
            'postStatus' => $postStatus,
            'images' => $images,
            'posterImages' => $posterImages,
            'canViewPosters' => $canViewPosters,
            'quickSightseeings' => $quickSightseeings,
            'seenMatches' => $seenMatches,
            'postType' => $postType,
            'postModel' => $postModel,
            'supporterFaces' => app(FacePile::class)->supporters($postModel, $user, excludeViewer: true),
            'visitors' => app(PostVisitors::class)->forPage($postModel),
            'reunionHelpers' => $reunitedPet === null ? collect() : app(FacePile::class)->helpers($postModel, $user),
            'reunionHelpersCount' => $reunitedPet === null ? 0 : app(CaseHelpers::class)->query($postModel)->count(),
            'huellarPatches' => $huellarPatches,
            'isOwner' => $isOwner,
            'canReportReunion' => $canReportReunion,
            'ownerToolsCount' => $ownerToolsCount,
            'canGeneratePoster' => ! $pet->hasInvalidPhoto() && ($isOwner || (bool) $user?->can('system')),
            'aiPosterEnabled' => (bool) config('biz.poster_studio.ai_image_enabled', true),
            'structuredData' => $this->buildPetStructuredData->toJson($postModel),
        ]);
    }

    private function resolveReunitedPet(object $postModel): ?ReunitedPet
    {
        if ($postModel->reunitedPet) {
            return $postModel->reunitedPet;
        }

        if ($postModel instanceof LostPet) {
            return ReunitedPet::where('lost_id', $postModel->id)->latest('id')->first();
        }

        if ($postModel instanceof FoundPet) {
            return ReunitedPet::where('found_id', $postModel->id)->latest('id')->first();
        }

        return null;
    }
}
