<?php

use App\Ads\Http\Controllers\ClickController;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\Admin\AdminBackgroundsController;
use App\Http\Controllers\Admin\AdminContactsController;
use App\Http\Controllers\Admin\AdminCredentialsController;
use App\Http\Controllers\Admin\AdminGatheringsController;
use App\Http\Controllers\Admin\AdminJourneyMaintenanceController;
use App\Http\Controllers\Admin\AdminJourneysController;
use App\Http\Controllers\Admin\AdminJourneyStepsController;
use App\Http\Controllers\Admin\AdminMeetupsController;
use App\Http\Controllers\Admin\AdminPetInstructionsController;
use App\Http\Controllers\Admin\AdminPetsController;
use App\Http\Controllers\Admin\AdminPhoneReportsController;
use App\Http\Controllers\Admin\AdminPosterImagesController;
use App\Http\Controllers\Admin\AdminSightseeingsController;
use App\Http\Controllers\Admin\AdminSponsorContractsController;
use App\Http\Controllers\Admin\AdminSponsorCreativesController;
use App\Http\Controllers\Admin\AdminSponsorReportsController;
use App\Http\Controllers\Admin\AdminSponsorsController;
use App\Http\Controllers\Admin\AdminSubmissionsController;
use App\Http\Controllers\Admin\AdminTagsController;
use App\Http\Controllers\Admin\AdminTagStatsController;
use App\Http\Controllers\Admin\AdminTestimonialsController;
use App\Http\Controllers\Admin\AdminUsersController;
use App\Http\Controllers\Admin\AdminZonesController;
use App\Http\Controllers\Admin\AdoptedPostController;
use App\Http\Controllers\Admin\AiUsageController;
use App\Http\Controllers\Admin\AnnouncementsController;
use App\Http\Controllers\Admin\ApiRequestsController;
use App\Http\Controllers\Admin\AppReportsController;
use App\Http\Controllers\Admin\AppStatsController as AdminAppStatsController;
use App\Http\Controllers\Admin\AssociateUserController;
use App\Http\Controllers\Admin\BannedIdentifiersController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\CalcoAccessBlocksAdminController;
use App\Http\Controllers\Admin\CalcoAccessRequestsAdminController;
use App\Http\Controllers\Admin\CalcoDifusionAdminController;
use App\Http\Controllers\Admin\CalcoModelsAdminController;
use App\Http\Controllers\Admin\CalcoPackagesAdminController;
use App\Http\Controllers\Admin\CalcoSummaryAdminController;
use App\Http\Controllers\Admin\CaseBriefingController;
use App\Http\Controllers\Admin\CaseReviewSparesController;
use App\Http\Controllers\Admin\ChangePetSpeciesController;
use App\Http\Controllers\Admin\ChangeSubmissionSpeciesController;
use App\Http\Controllers\Admin\CommentPetController;
use App\Http\Controllers\Admin\CommunitySettingsController;
use App\Http\Controllers\Admin\ContactViaTeamController;
use App\Http\Controllers\Admin\CspViolationsController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeleteCommentController;
use App\Http\Controllers\Admin\DeletePetController;
use App\Http\Controllers\Admin\DeleteSubmissionController;
use App\Http\Controllers\Admin\EbookController as AdminEbookController;
use App\Http\Controllers\Admin\EditPetSeoController;
use App\Http\Controllers\Admin\EditSubmissionController;
use App\Http\Controllers\Admin\ExchangeInboundCasesController as AdminExchangeInboundCasesController;
use App\Http\Controllers\Admin\ExchangePartnersController as AdminExchangePartnersController;
use App\Http\Controllers\Admin\ExpiryRemindersController;
use App\Http\Controllers\Admin\ExternalPostsController;
use App\Http\Controllers\Admin\FailedJobsController;
use App\Http\Controllers\Admin\FamiliesAdminController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\FindPetsController;
use App\Http\Controllers\Admin\FindPostController;
use App\Http\Controllers\Admin\FollowupAppClientsController;
use App\Http\Controllers\Admin\FormFunnelStatsController;
use App\Http\Controllers\Admin\FormTimingStatsController;
use App\Http\Controllers\Admin\FullPhotoSearchController;
use App\Http\Controllers\Admin\GeneralNotificationsController;
use App\Http\Controllers\Admin\GeneratePetSeoController;
use App\Http\Controllers\Admin\HuellarEditController;
use App\Http\Controllers\Admin\HuellarFetchController;
use App\Http\Controllers\Admin\HuellarPatchController;
use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\Admin\InstagramPublishingController;
use App\Http\Controllers\Admin\InstagramScheduleController;
use App\Http\Controllers\Admin\JobRunsController;
use App\Http\Controllers\Admin\LinkModerationController;
use App\Http\Controllers\Admin\LocalNetworkController;
use App\Http\Controllers\Admin\LostPetSightseeingController;
use App\Http\Controllers\Admin\MailgunUsageController;
use App\Http\Controllers\Admin\MatchCaseController as AdminMatchCaseController;
use App\Http\Controllers\Admin\MatchingSettingsController;
use App\Http\Controllers\Admin\MatchingShowcasesController as AdminMatchingShowcasesController;
use App\Http\Controllers\Admin\MediaReviewQueueController;
use App\Http\Controllers\Admin\MessagesController;
use App\Http\Controllers\Admin\MobileAppSettingsController;
use App\Http\Controllers\Admin\NewsletterSettingsController;
use App\Http\Controllers\Admin\OrphanedUploadsController;
use App\Http\Controllers\Admin\OutreachPlanController;
use App\Http\Controllers\Admin\PetCheckinController;
use App\Http\Controllers\Admin\PetComparisonFinderController;
use App\Http\Controllers\Admin\PetFeaturesController;
use App\Http\Controllers\Admin\PetFeatureSearchController;
use App\Http\Controllers\Admin\PetFeatureSettingsController;
use App\Http\Controllers\Admin\PetMediaClassificationController;
use App\Http\Controllers\Admin\PetMediaRepairController;
use App\Http\Controllers\Admin\PetPhotoValidationController;
use App\Http\Controllers\Admin\PetPictureController;
use App\Http\Controllers\Admin\PetPictureWatermarkController;
use App\Http\Controllers\Admin\PetPostTombstonesController;
use App\Http\Controllers\Admin\PetPrimaryPhotoController;
use App\Http\Controllers\Admin\PetRepositionController;
use App\Http\Controllers\Admin\PetThumbnailRegenerateController;
use App\Http\Controllers\Admin\PetTriageController;
use App\Http\Controllers\Admin\PetVerificationController;
use App\Http\Controllers\Admin\PhotoLookupsController as AdminPhotoLookupsController;
use App\Http\Controllers\Admin\PhotoSimilarityController;
use App\Http\Controllers\Admin\PrayersListController;
use App\Http\Controllers\Admin\ProvinceSummaryController;
use App\Http\Controllers\Admin\PruneBannedUserController;
use App\Http\Controllers\Admin\PushSettingsController;
use App\Http\Controllers\Admin\QuickPostSettingsController;
use App\Http\Controllers\Admin\QuickSearchesController as AdminQuickSearchesController;
use App\Http\Controllers\Admin\QuickSightingsController;
use App\Http\Controllers\Admin\QuickSightingSettingsController;
use App\Http\Controllers\Admin\QuickSightseeingHuellarController;
use App\Http\Controllers\Admin\QuickSightseeingLinkController;
use App\Http\Controllers\Admin\QuickSightseeingLocationController;
use App\Http\Controllers\Admin\QuickSightseeingProcessController;
use App\Http\Controllers\Admin\QuickSightseeingReunionController;
use App\Http\Controllers\Admin\QuickSightseeingReviewController;
use App\Http\Controllers\Admin\QuickSightseeingVisibilityController;
use App\Http\Controllers\Admin\RenamePetController;
use App\Http\Controllers\Admin\RenewPostController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReprocessSubmissionController;
use App\Http\Controllers\Admin\ReputationAdminController;
use App\Http\Controllers\Admin\ReunitedManagementController;
use App\Http\Controllers\Admin\ReviewListEntriesController;
use App\Http\Controllers\Admin\ReviewListRecipientsController;
use App\Http\Controllers\Admin\ReviewListsController;
use App\Http\Controllers\Admin\RewardsController;
use App\Http\Controllers\Admin\SearchWalksAdminController;
use App\Http\Controllers\Admin\SocialGroupCandidateController;
use App\Http\Controllers\Admin\SocialGroupController;
use App\Http\Controllers\Admin\SubmissionsDiffController;
use App\Http\Controllers\Admin\SystemActivityController;
use App\Http\Controllers\Admin\UpdateCommentController;
use App\Http\Controllers\Admin\UserActivityController;
use App\Http\Controllers\Admin\UserBanController;
use App\Http\Controllers\Admin\UserFollowupEmailsController;
use App\Http\Controllers\Admin\UserFreePostAllowanceController;
use App\Http\Controllers\Admin\UserIntakeAdminController;
use App\Http\Controllers\Admin\UserRolesController;
use App\Http\Controllers\Admin\VelitaSettingsController;
use App\Http\Controllers\Admin\WebSearchConsoleController;
use App\Http\Controllers\Admin\WebSearchController;
use App\Http\Controllers\Admin\WebSearchImageController;
use App\Http\Controllers\Admin\WebSearchRunsController;
use App\Http\Controllers\Admin\WebSightingsController;
use App\Http\Controllers\Admin\YearlyReportController;
use App\Http\Controllers\API\CsrfTokenController;
use App\Http\Controllers\API\EbookProgressController;
use App\Http\Controllers\AppLinkController;
use App\Http\Controllers\ArchivedPostController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BrowsePetsController;
use App\Http\Controllers\CalcoVerifyController;
use App\Http\Controllers\CaseReviewController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\ComparisonsController;
use App\Http\Controllers\ContactDetailsController;
use App\Http\Controllers\ConversationMessagesController;
use App\Http\Controllers\CredentialController;
use App\Http\Controllers\CredentialInviteController;
use App\Http\Controllers\CredentialLandingController;
use App\Http\Controllers\CredentialLostReportController;
use App\Http\Controllers\CredentialReissueController;
use App\Http\Controllers\CredentialRenewalController;
use App\Http\Controllers\CredentialSettingsController;
use App\Http\Controllers\Dashboard\DashboardController as UserDashboardController;
use App\Http\Controllers\DeceasedPetController;
use App\Http\Controllers\DesistedPostController;
use App\Http\Controllers\DeveloperKeysController;
use App\Http\Controllers\DevelopersController;
use App\Http\Controllers\EbookController;
use App\Http\Controllers\ExchangeConsentController;
use App\Http\Controllers\ExtensionConnectController;
use App\Http\Controllers\Family\FamilyInvitationController;
use App\Http\Controllers\Family\PetFamilyController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\FormFunnelController;
use App\Http\Controllers\FormPhotoUploadController;
use App\Http\Controllers\FoundCatsController;
use App\Http\Controllers\FoundDogsController;
use App\Http\Controllers\FoundPetCareFlagController;
use App\Http\Controllers\GatheringFoundPetController;
use App\Http\Controllers\GatheringInstagramController;
use App\Http\Controllers\GatheringLostPetController;
use App\Http\Controllers\GatheringMembersController;
use App\Http\Controllers\GatheringsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HowItWorksController;
use App\Http\Controllers\InboxSafetyController;
use App\Http\Controllers\InstagramConsentController;
use App\Http\Controllers\InstagramStoryDownloadController;
use App\Http\Controllers\InstructionsLostController;
use App\Http\Controllers\InstructionsLostFollowupController;
use App\Http\Controllers\InstructionsReasonsController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ListingFoundController;
use App\Http\Controllers\ListingLostController;
use App\Http\Controllers\ListingSeenController;
use App\Http\Controllers\LocalNetwork\JoinLocalNetworkController;
use App\Http\Controllers\LocalNetwork\LocalNetworkMissionController;
use App\Http\Controllers\LocalNetwork\PetLocalNetworkController;
use App\Http\Controllers\LocalNetworkInviteController;
use App\Http\Controllers\LostCatsController;
use App\Http\Controllers\LostDogsController;
use App\Http\Controllers\LostPetRewardController;
use App\Http\Controllers\MapsController;
use App\Http\Controllers\MatchCaseController;
use App\Http\Controllers\MeetupsController;
use App\Http\Controllers\MobileApp\AppCaseLinkController;
use App\Http\Controllers\MyCredentialsController;
use App\Http\Controllers\MyInboxController;
use App\Http\Controllers\Networks\InstagramAccountsController;
use App\Http\Controllers\NewsletterPreferencesController;
use App\Http\Controllers\NotificationPreferencesController;
use App\Http\Controllers\NotificationsController;
use App\Http\Controllers\OutboundLinkController;
use App\Http\Controllers\Ownership\PostOwnershipController;
use App\Http\Controllers\PetComparisonCommentController;
use App\Http\Controllers\PetController;
use App\Http\Controllers\PetCredentialController;
use App\Http\Controllers\PetFollowupController;
use App\Http\Controllers\PetInstagramStoryController;
use App\Http\Controllers\PetJourneyController;
use App\Http\Controllers\PetLinksController;
use App\Http\Controllers\PetMatchController;
use App\Http\Controllers\PetOutreachController;
use App\Http\Controllers\PetPDFController;
use App\Http\Controllers\PetSightseeingMatchController;
use App\Http\Controllers\PetSocialLeadController;
use App\Http\Controllers\PetSupportController;
use App\Http\Controllers\PetTagsController;
use App\Http\Controllers\PetVelitaController;
use App\Http\Controllers\PhoneReportController;
use App\Http\Controllers\PhotoLookupController;
use App\Http\Controllers\PostCheckinController;
use App\Http\Controllers\PostCompletionController;
use App\Http\Controllers\PosterStudioController;
use App\Http\Controllers\PostPhotoController;
use App\Http\Controllers\PressController;
use App\Http\Controllers\PrivacyPolicyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProtectedMediaController;
use App\Http\Controllers\PublicLocalNetworkController;
use App\Http\Controllers\PublicProfileController;
use App\Http\Controllers\PushSubscriptionsController;
use App\Http\Controllers\QuickPostController;
use App\Http\Controllers\QuickPostPhoneController;
use App\Http\Controllers\QuickSearchController;
use App\Http\Controllers\QuickSightingClaimController;
use App\Http\Controllers\QuickSightingController;
use App\Http\Controllers\QuickSightingFollowupController;
use App\Http\Controllers\QuickSightseeingBrowseController;
use App\Http\Controllers\ReportDirectoryController;
use App\Http\Controllers\ReputationController;
use App\Http\Controllers\ReunionReactionController;
use App\Http\Controllers\ReunionsController;
use App\Http\Controllers\ReunionVisibilityController;
use App\Http\Controllers\ReunitedCatsController;
use App\Http\Controllers\ReunitedDogsController;
use App\Http\Controllers\ReunitedPetController;
use App\Http\Controllers\ReviewListGuestController;
use App\Http\Controllers\ReviewListRecipientController;
use App\Http\Controllers\ReviewListVoteController;
use App\Http\Controllers\RewardsTermsController;
use App\Http\Controllers\SearchPetsController;
use App\Http\Controllers\SearchReportController;
use App\Http\Controllers\SearchWalkLetterController;
use App\Http\Controllers\SearchWalksController;
use App\Http\Controllers\SearchWalksOptinController;
use App\Http\Controllers\SearchWalkVolunteerController;
use App\Http\Controllers\SeenCatsController;
use App\Http\Controllers\SeenDogsController;
use App\Http\Controllers\SeenPetsController;
use App\Http\Controllers\Seguimiento\SeguimientoApiController;
use App\Http\Controllers\Seguimiento\SeguimientoController;
use App\Http\Controllers\SighterVerdictController;
use App\Http\Controllers\SimilarFoundMapsController;
use App\Http\Controllers\SimilarLostMapsController;
use App\Http\Controllers\SponsorRedirectController;
use App\Http\Controllers\StartConversationController;
use App\Http\Controllers\Store\BookletsController;
use App\Http\Controllers\Store\CalcoAccessRequestController;
use App\Http\Controllers\Store\CalcoDifusionController;
use App\Http\Controllers\Store\CalcoDifusorController;
use App\Http\Controllers\Store\CalcoPackageController;
use App\Http\Controllers\Store\CalcoPackageFollowupController;
use App\Http\Controllers\Store\CalcoPrintController;
use App\Http\Controllers\Store\CalcosController;
use App\Http\Controllers\Store\CalcoVenueController;
use App\Http\Controllers\Store\ReadBookletController;
use App\Http\Controllers\SubmissionCompleteController;
use App\Http\Controllers\SubmissionsController;
use App\Http\Controllers\SubmissionStatusController;
use App\Http\Controllers\TermsAndConditionsController;
use App\Http\Controllers\TestimonialController;
use App\Http\Controllers\TinderFoundController;
use App\Http\Controllers\TinderLostController;
use App\Http\Controllers\UserIntakeController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\Widgets\FestivePetsController;
use App\Http\Controllers\Widgets\FoundPetsController;
use App\Http\Controllers\Widgets\NearbyPetsController;
use App\Http\Controllers\Widgets\PetMarqueeController;
use App\Http\Controllers\Widgets\ReunitedPetsController;
use App\Http\Controllers\ZoneController;
use App\Http\Middleware\EnsureQuickPostAvailable;
use App\Http\Middleware\PlainWallForAgents;
use App\Http\Middleware\RedirectToQuickPost;
use App\Services\QuickPost\PostCompletion;
use App\Services\SocialLeads\SocialLeads;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\MarkdownResponse\Middleware\ProvideMarkdownResponse;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', [HomeController::class, 'index'])->middleware([PlainWallForAgents::class, ProvideMarkdownResponse::class])->name('home');
Route::get('/inicio', [HomeController::class, 'full'])->middleware(ProvideMarkdownResponse::class)->name('home.full');
Route::get('/api/inicio/muro', [HomeController::class, 'feed'])->name('home.feed');
Route::get('/generador-de-carteles', [PosterStudioController::class, 'index'])->name('poster-studio.index');
Route::post('/poster-studio', [PosterStudioController::class, 'generate'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('poster-studio.generate');
Route::post('/poster-studio/revisar-descripcion', [PosterStudioController::class, 'refine'])
    ->middleware(['auth', 'throttle:12,1'])
    ->name('poster-studio.refine');
Route::get('/poster-studio/precargar/{pet}', [PosterStudioController::class, 'prefill'])
    ->middleware(['auth', 'can:system'])
    ->name('poster-studio.prefill');
Route::post('/mascota/{pet}/cartel', [PosterStudioController::class, 'quickGenerate'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('pet.poster.generate');
Route::post('/mascota/{pet}/cartel/ia', [PosterStudioController::class, 'quickGenerateAi'])
    ->middleware(['auth', 'throttle:4,1'])
    ->name('pet.poster.generate-ai');
Route::get('/mascota/{pet}/cartel/estado', [PosterStudioController::class, 'quickStatus'])
    ->middleware(['auth', 'throttle:60,1'])
    ->name('pet.poster.status');
Route::delete('/mascota/{pet}/carteles/{media}', [PosterStudioController::class, 'deletePoster'])
    ->middleware(['auth', 'throttle:20,1'])
    ->name('pet.poster.delete');

Route::get('/feed', [FeedController::class, 'index'])->middleware(['auth'])->name('feed');
Route::middleware(['auth', 'throttle:feed-api'])->group(function () {
    Route::get('/api/feed', [FeedController::class, 'fetch'])->name('api.feed');
});

Route::get('/terminos-y-condiciones', [TermsAndConditionsController::class, 'index'])->name('terms');
Route::get('/terminos-y-condiciones/versiones', [TermsAndConditionsController::class, 'versions'])->name('terms.versions');
Route::get('/terminos-y-condiciones/versiones/{version}', [TermsAndConditionsController::class, 'version'])->name('terms.version');

Route::get('/politica-de-privacidad', [PrivacyPolicyController::class, 'index'])->name('privacy');
Route::get('/politica-de-privacidad/versiones', [PrivacyPolicyController::class, 'versions'])->name('privacy.versions');
Route::get('/politica-de-privacidad/versiones/{version}', [PrivacyPolicyController::class, 'version'])->name('privacy.version');
Route::get('/desarrolladores', [DevelopersController::class, 'index'])->name('developers.index');
Route::get('/desarrolladores/agentes', [DevelopersController::class, 'agents'])->name('developers.agents');
Route::get('/desarrolladores/estandar/{version?}', [DevelopersController::class, 'standard'])
    ->where('version', '\d+\.\d+\.\d+')
    ->name('developers.standard');
Route::get('/desarrolladores/estandar/{version}/pet.schema.json', [DevelopersController::class, 'schema'])
    ->where('version', '\d+\.\d+\.\d+')
    ->name('developers.standard.schema');
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/desarrolladores/claves', [DeveloperKeysController::class, 'index'])->name('developers.keys.index');
    Route::post('/desarrolladores/claves', [DeveloperKeysController::class, 'store'])->middleware('throttle:5,1')->name('developers.keys.store');
    Route::post('/desarrolladores/claves/{exchangePartner}/emitir', [DeveloperKeysController::class, 'issue'])->middleware('throttle:10,1')->name('developers.keys.issue');
    Route::post('/desarrolladores/claves/{exchangePartner}/condiciones-publicacion', [DeveloperKeysController::class, 'acceptWriteTerms'])->middleware('throttle:10,1')->name('developers.keys.write-terms');
});
Route::get('/desarrolladores/intercambio/{version?}', [DevelopersController::class, 'exchange'])
    ->where('version', '\d+\.\d+\.\d+')
    ->name('developers.exchange');
Route::get('/desarrolladores/intercambio/{version}/openapi.json', [DevelopersController::class, 'openApi'])
    ->where('version', '\d+\.\d+\.\d+')
    ->name('developers.exchange.openapi');
Route::get('/ayuda/guia-de-fotos', fn () => view('help.photo-guidelines'))->name('help.photo-guidelines');

Route::get('/comunidad', [CommunityController::class, 'index'])->name('community.index');

// Gatherings - Public routes
Route::get('/agrupaciones', [GatheringsController::class, 'index'])->name('gatherings.index');

Route::get('/instructivo/perdidos', [InstructionsLostController::class, 'index'])->name('instructions.lost');
Route::get('/instructivo/perdidos/seguimiento', [InstructionsLostFollowupController::class, 'index'])->name('instructions.lost.followup');
Route::get('/instructivo/motivos', [InstructionsReasonsController::class, 'index'])->name('instructions.reasons');

Route::get('/tienda-solidaria', [BookletsController::class, 'index'])->name('store.booklets.index');
Route::get('/guia/{booklet}/lectura', ReadBookletController::class)->name('booklet.read');

Route::get('/calcos-adhesivas', [CalcosController::class, 'index'])->name('store.calcos.index');
Route::get('/calcos-adhesivas/imprimir', [CalcoPrintController::class, 'index'])->name('store.calcos.print');
Route::get('/calcos-adhesivas/difusion', [CalcoDifusionController::class, 'index'])->name('store.calcos.difusion');
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/calcos-adhesivas/difusion/sumarme', [CalcoDifusorController::class, 'join'])->name('store.calcos.difusion.join');
    Route::post('/calcos-adhesivas/difusion/difusores', [CalcoDifusorController::class, 'store'])->name('store.calcos.difusion.difusor.store');
    Route::delete('/calcos-adhesivas/difusion/difusores', [CalcoDifusorController::class, 'destroy'])->name('store.calcos.difusion.difusor.destroy');
    Route::get('/calcos-adhesivas/difusion/registrar-local', [CalcoVenueController::class, 'create'])->name('store.calcos.difusion.venues.create');
    Route::post('/calcos-adhesivas/difusion/registrar-local', [CalcoVenueController::class, 'store'])->middleware('throttle:20,1')->name('store.calcos.difusion.venues.store');
});
Route::get('/calcos-adhesivas/imprimir/{calcoModel:slug}/vista-previa.webp', [CalcoPrintController::class, 'preview'])->name('store.calcos.print.preview');
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/calcos-adhesivas/imprimir/solicitar', [CalcoAccessRequestController::class, 'create'])->name('store.calcos.print.request');
    Route::post('/calcos-adhesivas/imprimir/solicitar', [CalcoAccessRequestController::class, 'store'])->name('store.calcos.print.request.store');
    Route::post('/calcos-adhesivas/imprimir/paquetes', [CalcoPackageController::class, 'store'])->middleware('throttle:10,1')->name('store.calcos.print.packages.store');
    Route::get('/calcos-adhesivas/imprimir/paquetes/{calcoPackage}/descargar', [CalcoPackageController::class, 'download'])->name('store.calcos.print.packages.download');
    Route::get('/calcos-adhesivas/imprimir/paquetes/{calcoPackage}/contanos', [CalcoPackageFollowupController::class, 'show'])->name('store.calcos.print.packages.followup');
    Route::post('/calcos-adhesivas/imprimir/paquetes/{calcoPackage}/contanos', [CalcoPackageFollowupController::class, 'store'])->name('store.calcos.print.packages.followup.store');
});
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/calcos/verificar', [CalcoVerifyController::class, 'lookup'])->name('calcos.verify.lookup');
    Route::get('/calcos/verificar/{code}', [CalcoVerifyController::class, 'show'])->name('calcos.verify');
});
Route::get('/caminatas-solidarias', [SearchWalksController::class, 'index'])->name('search-walks.index');
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/caminatas-solidarias/sumarme', [SearchWalkVolunteerController::class, 'join'])->name('search-walks.volunteer.join');
    Route::post('/caminatas-solidarias/vecinos', [SearchWalkVolunteerController::class, 'store'])->name('search-walks.volunteer.store');
    Route::delete('/caminatas-solidarias/vecinos', [SearchWalkVolunteerController::class, 'destroy'])->name('search-walks.volunteer.destroy');
});
Route::permanentRedirect('/bienvenida', '/');
Route::middleware(['auth'])->group(function () {
    Route::get('/contanos-sobre-vos', [UserIntakeController::class, 'show'])->name('intake.show');
    Route::post('/contanos-sobre-vos', [UserIntakeController::class, 'store'])->name('intake.store');
    Route::post('/contanos-sobre-vos/mas-tarde', [UserIntakeController::class, 'snooze'])->name('intake.snooze');
    Route::get('/contanos-sobre-vos/gracias', [UserIntakeController::class, 'thanks'])->name('intake.thanks');
    Route::get('/contanos-sobre-vos/seguir', [UserIntakeController::class, 'continue'])->name('intake.continue');
});
Route::get('/calcos-adhesivas/instrucciones', [CalcosController::class, 'instrucciones'])->name('store.calcos.instrucciones');

Route::get('/swipe/perdidos', [TinderLostController::class, 'index'])->name('tinder.lost.index');
Route::get('/api/tinder/lost', [TinderLostController::class, 'fetch'])->name('api.tinder.lost.fetch');

Route::get('/listado/perdidos', [ListingLostController::class, 'index'])->middleware(ProvideMarkdownResponse::class)->name('listing.lost.index');
Route::post('/api/listing/lost', [ListingLostController::class, 'fetch'])->name('api.listing.lost.fetch');

Route::get('/swipe/encontrados', [TinderFoundController::class, 'index'])->name('tinder.found.index');
Route::get('/api/tinder/found', [TinderFoundController::class, 'fetch'])->name('api.tinder.found.fetch');

Route::get('/listado/encontrados', [ListingFoundController::class, 'index'])->middleware(ProvideMarkdownResponse::class)->name('listing.found.index');
Route::post('/api/listing/found', [ListingFoundController::class, 'fetch'])->name('api.listing.found.fetch');

Route::get('/listado/avistados', [ListingSeenController::class, 'index'])->middleware(ProvideMarkdownResponse::class)->name('listing.seen.index');
Route::post('/api/listing/seen', [ListingSeenController::class, 'fetch'])->name('api.listing.seen.fetch');

Route::get('/api/submissions/check-status/{formSubmission}', [SubmissionStatusController::class, 'checkStatus']);

Route::post('/api/mascota/{pet}/contacto', [ContactDetailsController::class, 'getContactDetails'])->name('api.pet.contact.details');

Route::get('/api/csrf-token', [CsrfTokenController::class, 'show'])->name('api.csrf-token');

Route::get('/seguimiento', [SeguimientoController::class, 'index'])->name('seguimiento.index');
Route::get('/seguimiento/sw.js', [SeguimientoController::class, 'sw'])->name('seguimiento.sw');
Route::get('/seguimiento/manifest.webmanifest', [SeguimientoController::class, 'manifest'])->name('seguimiento.manifest');
Route::get('/seguimiento/{petId}', [SeguimientoController::class, 'index'])->whereNumber('petId')->name('seguimiento.pet');
Route::prefix('api/seguimiento')->name('api.seguimiento.')->group(function () {
    Route::get('/lookup/{pet}', [SeguimientoApiController::class, 'lookup'])->name('lookup');
    Route::get('/updates', [SeguimientoApiController::class, 'updates'])->name('updates');
    Route::get('/version', [SeguimientoApiController::class, 'version'])->name('version');
    Route::post('/client/heartbeat', [SeguimientoApiController::class, 'heartbeat'])->middleware('throttle:120,1')->name('heartbeat');
});

Route::get('/reportes/partes', [ReportDirectoryController::class, 'index'])->name('public.reports.index');
Route::get('/reportes/partes/{filename}', [ReportDirectoryController::class, 'show'])->name('public.reports.show');

Route::get('/blog', [BlogController::class, 'index'])->middleware(ProvideMarkdownResponse::class)->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->middleware(ProvideMarkdownResponse::class)->name('blog.show');

Route::get('/ebooks', [EbookController::class, 'index'])->name('ebooks.index');
Route::get('/ebooks/{slug}', [EbookController::class, 'show'])->name('ebooks.show');
Route::get('/ebooks/{slug}/leer', [EbookController::class, 'read'])->name('ebooks.read');

// Ebook progress tracking API (web auth)
Route::middleware('auth')->prefix('api')->group(function () {
    Route::get('/ebooks/{ebook}/progress', [EbookProgressController::class, 'get']);
    Route::post('/ebooks/{ebook}/progress', [EbookProgressController::class, 'update']);
    Route::post('/ebooks/{ebook}/complete', [EbookProgressController::class, 'markComplete']);
});

Route::get('/robots.txt', [DevelopersController::class, 'robots'])->name('agent-files.robots');
Route::get('/llms.txt', [DevelopersController::class, 'llms'])->name('agent-files.llms');
Route::get('/.well-known/llms.txt', [DevelopersController::class, 'llms'])->name('agent-files.llms-well-known');

Route::get('/sitemap.xml', function () {
    $path = storage_path('app/public/sitemap.xml');

    if (! file_exists($path)) {
        abort(404);
    }

    return response()->file($path, [
        'Content-Type' => 'application/xml',
    ]);
})->name('sitemap');

Route::middleware('auth')->group(function () {
    Route::get('/notificaciones', [NotificationsController::class, 'index'])->name('notifications.index');
    Route::get('/notificaciones/pendientes', [NotificationsController::class, 'feed'])->middleware('throttle:120,1')->name('notifications.feed');
    Route::post('/notificaciones/leer-todas', [NotificationsController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notificaciones/{notification}/leer', [NotificationsController::class, 'markRead'])->name('notifications.read');
    Route::get('/notificaciones/{notification}/abrir', [NotificationsController::class, 'open'])->name('notifications.open');
    Route::put('/notificaciones/preferencias', [NotificationPreferencesController::class, 'update'])->name('notifications.preferences.update');
    Route::post('/notificaciones/dispositivos', [PushSubscriptionsController::class, 'store'])->middleware('throttle:30,1')->name('push.subscriptions.store');
    Route::delete('/notificaciones/dispositivos', [PushSubscriptionsController::class, 'destroy'])->middleware('throttle:30,1')->name('push.subscriptions.destroy');
    Route::get('/notificaciones/push/{delivery}', [PushSubscriptionsController::class, 'open'])->name('push.open');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/username', [ProfileController::class, 'updateUsername'])->name('profile.username.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/mi-historial', function () {
        return view('browsing-history.index');
    })->name('browsing.history');

    // Pet Support System (Toggle)
    Route::post('/mascota/apoyar', [PetSupportController::class, 'toggle'])->name('pet.support.toggle');

    Route::get('/reencuentros', [ReunionsController::class, 'index'])->name('reunions.index');
    Route::post('/reencuentros/{type}/{id}/reaccion', [ReunionReactionController::class, 'toggle'])
        ->whereIn('type', ['reunion', 'lost', 'found'])
        ->whereNumber('id')
        ->middleware('throttle:60,1')
        ->name('reunions.react');
    Route::post('/reencuentros/{type}/{id}/visibilidad', [ReunionVisibilityController::class, 'update'])
        ->whereIn('type', ['reunion', 'lost', 'found'])
        ->whereNumber('id')
        ->name('reunions.visibility');
});

// Pet Support System (Public Supporters List)
Route::get('/mascota/apoyadores', [PetSupportController::class, 'supporters'])->name('pet.support.list');

Route::middleware('auth')->group(function () {
    Route::get('/mensajes', [MyInboxController::class, 'index'])->name('inbox.index');
    Route::get('/mensajes/equipo', [StartConversationController::class, 'createForTeam'])->name('inbox.team');
    Route::post('/mensajes/equipo', [StartConversationController::class, 'storeForTeam'])->middleware('throttle:inbox-message')->name('inbox.team.store');
    Route::get('/mensajes/mascota/{pet}', [StartConversationController::class, 'create'])->name('inbox.compose');
    Route::post('/mensajes/mascota/{pet}', [StartConversationController::class, 'store'])->middleware('throttle:inbox-message')->name('inbox.start');
    Route::post('/mensajes/mensaje/{message}/reportar', [InboxSafetyController::class, 'report'])->name('inbox.report');

    Route::whereNumber('conversation')->group(function () {
        Route::get('/mensajes/{conversation}', [MyInboxController::class, 'show'])->name('inbox.show');
        Route::get('/mensajes/{conversation}/nuevos', [MyInboxController::class, 'poll'])->middleware('throttle:120,1')->name('inbox.poll');
        Route::post('/mensajes/{conversation}', [ConversationMessagesController::class, 'store'])->middleware('throttle:inbox-message')->name('inbox.reply');
        Route::post('/mensajes/{conversation}/archivar', [MyInboxController::class, 'archive'])->name('inbox.archive');
        Route::post('/mensajes/{conversation}/desarchivar', [MyInboxController::class, 'unarchive'])->name('inbox.unarchive');
        Route::post('/mensajes/{conversation}/bloquear', [InboxSafetyController::class, 'block'])->name('inbox.block');
        Route::delete('/mensajes/{conversation}/bloquear', [InboxSafetyController::class, 'unblock'])->name('inbox.unblock');
    });
});

Route::middleware('auth')->get('/mi-cuenta/confianza', [ReputationController::class, 'show'])->name('reputation.show');

// Any account links the phone app (mm-mobile docs/staff.md): sightings without the wait, staff tools for staff.
Route::middleware('auth')->group(function () {
    Route::get('/mi-cuenta/app-del-telefono', [AppLinkController::class, 'show'])->name('app-link.show');
    Route::post('/mi-cuenta/app-del-telefono', [AppLinkController::class, 'store'])->middleware('throttle:10,1')->name('app-link.store');
    Route::delete('/mi-cuenta/app-del-telefono/{phone}', [AppLinkController::class, 'destroy'])->name('app-link.destroy');
});
Route::redirect('/mi-cuenta/telefonos-del-equipo', '/mi-cuenta/app-del-telefono', 301);

Route::get('/info/programa-de-recompensas', [RewardsTermsController::class, 'index'])->name('rewards.terms');

require __DIR__.'/auth.php';

Route::get('/autogestion', [LandingController::class, 'index'])->name('autogestion');

Route::get('/mapa', [MapsController::class, 'index'])->name('maps');
Route::get('/comparaciones/{pet}', [ComparisonsController::class, 'index'])->name('pet.comparisons.index');
Route::get('/similitudes', [PetMatchController::class, 'index'])->name('pet.matches.index');
Route::get('/similitudes/avistajes', [PetSightseeingMatchController::class, 'index'])->name('pet.sightseeings.index');
Route::post('/similitudes/avistajes/upvote/{petSightseeing}', [PetSightseeingMatchController::class, 'upvote'])->name('pet.sightseeings.upvote');
Route::post('/similitudes/avistajes/downvote/{petSightseeing}', [PetSightseeingMatchController::class, 'downvote'])->name('pet.sightseeings.downvote');
Route::get('/similitudes/{petComparison}', [PetMatchController::class, 'show'])->name('pet.matches.show');
Route::get('/similitudes/avistajes/{petSightseeing}', [PetSightseeingMatchController::class, 'show'])->name('pet.sightseeings.show');
Route::post('/similitudes/upvote/{petComparison}', [PetMatchController::class, 'upvote'])->name('pet.matches.upvote');
Route::post('/similitudes/downvote/{petComparison}', [PetMatchController::class, 'downvote'])->name('pet.matches.downvote');
Route::post('/similitudes/{petComparison}/comentar', [PetComparisonCommentController::class, 'store'])
    ->middleware('auth')
    ->name('pet.matches.comment');

// Proceso de coincidencias: una vez que una comparativa es marcada como
// "vale la pena revisarla", las dos familias la resuelven acá. El enlace con
// token existe para quien no tiene cuenta (o no inició sesión) y da los mismos
// permisos que la sesión, salvo que la sesión siempre gana (ver actor resolver).
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/coincidencias', [MatchCaseController::class, 'index'])->name('match-cases.index');
});
Route::get('/coincidencias/{matchCase}', [MatchCaseController::class, 'show'])->name('match-cases.show');
Route::get('/coincidencias/{matchCase}/{token}', [MatchCaseController::class, 'show'])->name('match-cases.show-token');
Route::post('/coincidencias/{matchCase}/respuesta', [MatchCaseController::class, 'decide'])
    ->middleware('throttle:20,1')
    ->name('match-cases.decide');
Route::post('/coincidencias/{matchCase}/mensajes', [MatchCaseController::class, 'storeMessage'])
    ->middleware('throttle:20,1')
    ->name('match-cases.messages.store');
Route::post('/coincidencias/{matchCase}/reportar', [MatchCaseController::class, 'reportAbuse'])
    ->middleware('throttle:5,1')
    ->name('match-cases.report');

// Listas de revisión: la familia entra con su enlace firmado (vence a las 72 h)
// y la vista de invitado es de solo lectura, sin datos de contacto.
Route::get('/listas/{reviewList}', [ReviewListGuestController::class, 'show'])->name('review-lists.guest');
Route::get('/listas/{reviewList}/familia/{recipient}', [ReviewListRecipientController::class, 'show'])->name('review-lists.recipient.show');
Route::post('/listas/{reviewList}/familia/{recipient}/nuevo-enlace', [ReviewListRecipientController::class, 'requestLink'])
    ->middleware('throttle:5,1')
    ->name('review-lists.recipient.request-link');
Route::post('/listas/{reviewList}/familia/{recipient}/par/{entry}/respuesta', [ReviewListRecipientController::class, 'decide'])
    ->middleware('throttle:30,1')
    ->name('review-lists.recipient.decide');
Route::middleware(['auth'])->group(function () {
    Route::post('/listas/{reviewList}/par/{entry}/voto', [ReviewListVoteController::class, 'vote'])
        ->middleware('throttle:60,1')
        ->name('review-lists.vote');
    Route::get('/listas/{reviewList}/par/{entry}/responder', [ReviewListVoteController::class, 'respond'])->name('review-lists.respond');
});
Route::post('/listas/{reviewList}/familia/{recipient}/par/{entry}/contacto', [ReviewListRecipientController::class, 'reveal'])
    ->middleware('throttle:30,1')
    ->name('review-lists.recipient.reveal');

Route::get('/redes/instagram', [InstagramAccountsController::class, 'index'])->name('networks.instagram.index');

Route::get('/salir/{link}', OutboundLinkController::class)->name('links.out');

// Patrocinios locales: página pública de zona y salida hacia el patrocinador.
// El destino nunca viaja en la request: se resuelve desde la pieza aprobada.
Route::get('/zona/{zone}', [ZoneController::class, 'show'])->name('zones.show');
Route::get('/patrocinadores/{sponsor}/salida', SponsorRedirectController::class)
    ->middleware('throttle:'.config('sponsors.redirect_rate_limit', '60,1'))
    ->name('sponsors.out');

// Única vía de lectura de las imágenes que no son públicas: cada pedido pasa por
// MediaGate antes de devolver un byte.
Route::get('/media/{media}/{conversion?}', ProtectedMediaController::class)
    ->where('conversion', '[a-z_\\-]+')
    ->name('media.protected');

Route::get('/mascota/ficha/{pet}', [PetController::class, 'show'])
    ->middleware(ProvideMarkdownResponse::class)
    ->missing(fn (Request $request) => app(ArchivedPostController::class)->forPet($request->route('pet')))
    ->name('pet.profile');
Route::get('/mascota/seguimiento/{pet}', [PetFollowupController::class, 'show'])->name('pet.followup');

// Chequeo de estado: el moderador pregunta si el caso sigue abierto y la
// familia o el tránsito responde desde el email, sin iniciar sesión.
Route::get('/chequeo/{postCheckin:token}', [PostCheckinController::class, 'show'])->name('post-checkin.show');
Route::post('/chequeo/{postCheckin:token}', [PostCheckinController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('post-checkin.answer');

// Plan de difusión: grupos comunitarios donde publicar un caso (MMN)
Route::get('/mascota/{pet}/difusion', [PetOutreachController::class, 'show'])->name('pet.outreach.show');
Route::post('/mascota/{pet}/difusion/generar', [PetOutreachController::class, 'refresh'])->name('pet.outreach.refresh');
Route::post('/mascota/{pet}/difusion/agregar', [PetOutreachController::class, 'attach'])->name('pet.outreach.attach');
Route::post('/mascota/{pet}/difusion/enviar', [PetOutreachController::class, 'notify'])->name('pet.outreach.notify');
Route::post('/mascota/{pet}/difusion/{target}/estado', [PetOutreachController::class, 'updateStatus'])->name('pet.outreach.targets.status');
Route::delete('/mascota/{pet}/difusion/{target}', [PetOutreachController::class, 'detach'])->name('pet.outreach.targets.destroy');

// Recorrido del caso: los pasos concretos que la familia va dando (MMN)
Route::get('/mascota/{pet}/recorrido', [PetJourneyController::class, 'show'])->name('pet.journey.show');
Route::post('/mascota/{pet}/recorrido/{state}/estado', [PetJourneyController::class, 'updateStatus'])->name('pet.journey.steps.status');

// IDM (Identificación de Mascota): el QR lleva al token, el número impreso sólo
// resuelve si la familia habilitó el acceso directo, y los enlaces viejos por id
// siguen entrando.
Route::get('/idm/{petCredential}/credencial.pdf', [PetCredentialController::class, 'pdf'])
    ->middleware(['auth', 'verified'])
    ->name('pet.credential.pdf');
Route::post('/idm/{petCredential}/contacto', [PetCredentialController::class, 'reveal'])
    ->middleware('throttle:6,1')
    ->name('pet.credential.reveal');
Route::post('/idm/{petCredential}/mensaje', [PetCredentialController::class, 'message'])
    ->middleware('throttle:6,1')
    ->name('pet.credential.message');
Route::get('/idm/{petCredential}', [PetCredentialController::class, 'show'])->name('pet.credential');

// Estado de la búsqueda: solo el dueño de una publicación con aporte (o el equipo).
Route::middleware('auth')->group(function () {
    Route::get('/mascota/ficha/{pet}/estado-de-la-busqueda', [SearchReportController::class, 'show'])->name('pet.search-report.show');
    Route::post('/mascota/ficha/{pet}/estado-de-la-busqueda', [SearchReportController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('pet.search-report.store');
});

// Repaso caso por caso: el dueño de una publicación de perdido (o moderación).
Route::middleware('auth')->group(function () {
    Route::get('/mascota/ficha/{pet}/repaso', [CaseReviewController::class, 'show'])->name('pet.case-review.show');
    Route::post('/mascota/ficha/{pet}/repaso', [CaseReviewController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('pet.case-review.store');
    Route::get('/mascota/ficha/{pet}/repaso/casos', [CaseReviewController::class, 'slides'])->name('pet.case-review.slides');
    Route::get('/mascota/ficha/{pet}/repaso/resumen', [CaseReviewController::class, 'summary'])->name('pet.case-review.summary');
    Route::post('/mascota/ficha/{pet}/repaso/marcas', [CaseReviewController::class, 'marks'])
        ->middleware('throttle:60,1')
        ->name('pet.case-review.marks');
    Route::post('/mascota/ficha/{pet}/repaso/casos/{caseReviewItem}/reservar', [CaseReviewController::class, 'spare'])
        ->middleware('throttle:60,1')
        ->name('pet.case-review.spare');
    Route::delete('/mascota/ficha/{pet}/repaso/casos/{caseReviewItem}/reservar', [CaseReviewController::class, 'unspare'])
        ->middleware('throttle:60,1')
        ->name('pet.case-review.unspare');
});

Route::get('/mascota/ficha/{pet}/avisar/reencuentro', [ReunitedPetController::class, 'create'])->name('pet.action.reunited.create');
Route::post('/mascota/ficha/{pet}/avisar/reencuentro', [ReunitedPetController::class, 'store'])->name('pet.action.reunited.store');
Route::get('/mascota/ficha/{pet}/avisar/reencuentro/gracias/{formSubmission:event_id}', [ReunitedPetController::class, 'thanks'])
    ->withoutScopedBindings()
    ->name('pet.action.reunited.thanks');

Route::get('/mascota/asociar-usuario', [AssociateUserController::class, 'create'])->name('moderation.associate-user.create');
Route::post('/mascota/asociar-usuario', [AssociateUserController::class, 'store'])->name('moderation.associate-user.store');

Route::post('/mascota/{pet}/renovar', [RenewPostController::class, 'execute'])->name('pet.renew.execute');
Route::post('/mascota/{pet}/vale-la-pena/{socialLead}/respuesta', [PetSocialLeadController::class, 'answer'])
    ->middleware(['auth', 'throttle:30,1'])
    ->name('pet.social-leads.answer');
Route::post('/mascota/{pet}/vale-la-pena/{socialLead}/ocultar', [PetSocialLeadController::class, 'hide'])
    ->middleware(['auth', 'permission:'.SocialLeads::STAFF_PERMISSION])
    ->name('pet.social-leads.hide');
Route::post('/mascota/{pet}/velitas', [PetVelitaController::class, 'store'])
    ->middleware(['auth', 'throttle:20,1'])
    ->name('pet.velitas.store');
Route::post('/mascota/{pet}/deceso', [DeceasedPetController::class, 'execute'])->name('pet.deceased.execute');
Route::get('/mascota/{pet}/arcoiris', [DeceasedPetController::class, 'memorial'])->name('pet.memorial');
Route::post('/mascota/{pet}/adoptar', [AdoptedPostController::class, 'execute'])->name('pet.adopted.execute');
Route::post('/mascota/{pet}/desistir', [DesistedPostController::class, 'execute'])->name('pet.desisted.execute');
Route::post('/mascota/{pet}/cuidados', [FoundPetCareFlagController::class, 'update'])->name('pet.care-flag.update');
Route::post('/mascota/{pet}/recompensa', [LostPetRewardController::class, 'update'])->name('pet.reward.update');
Route::post('/mascota/{pet}/intercambio', [ExchangeConsentController::class, 'update'])->name('pet.exchange-consent.update');
Route::post('/mascota/{pet}/instagram', [InstagramConsentController::class, 'update'])->name('pet.instagram-consent.update');
Route::post('/mascota/{pet}/caminatas', [SearchWalksOptinController::class, 'update'])->name('pet.search-walks.update');
Route::get('/familia/unirme/{token}', [FamilyInvitationController::class, 'show'])->name('family.invitation.show');
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/familia/unirme/{token}', [FamilyInvitationController::class, 'accept'])->name('family.invitation.accept');
    Route::post('/familia/unirme/{token}/rechazar', [FamilyInvitationController::class, 'decline'])->name('family.invitation.decline');
    Route::get('/familia/invitaciones/{invitation}', [FamilyInvitationController::class, 'showForAccount'])->name('family.account-invitation.show');
    Route::post('/familia/invitaciones/{invitation}', [FamilyInvitationController::class, 'acceptForAccount'])->name('family.account-invitation.accept');
    Route::post('/familia/invitaciones/{invitation}/rechazar', [FamilyInvitationController::class, 'declineForAccount'])->name('family.account-invitation.decline');
    Route::post('/mascota/{pet}/familia/links', [PetFamilyController::class, 'invite'])->name('pet.family.invite');
    Route::post('/mascota/{pet}/familia/invitar', [PetFamilyController::class, 'inviteAccount'])->middleware('throttle:10,60')->name('pet.family.invite-account');
    Route::delete('/mascota/{pet}/familia/links/{invitation}', [PetFamilyController::class, 'revoke'])->name('pet.family.revoke');
    Route::delete('/mascota/{pet}/familia/miembros/{member}', [PetFamilyController::class, 'remove'])->name('pet.family.remove');
    Route::post('/mascota/{pet}/familia/salir', [PetFamilyController::class, 'leave'])->name('pet.family.leave');
    Route::post('/mascota/{pet}/familia/miembros/{member}/ofrecer', [PetFamilyController::class, 'offerTransfer'])->name('pet.family.transfer.offer');
    Route::delete('/mascota/{pet}/familia/oferta', [PetFamilyController::class, 'cancelTransfer'])->name('pet.family.transfer.cancel');
    Route::post('/mascota/{pet}/familia/oferta/aceptar', [PetFamilyController::class, 'takeOver'])->name('pet.family.transfer.accept');
    Route::post('/mascota/{pet}/familia/oferta/rechazar', [PetFamilyController::class, 'declineTransfer'])->name('pet.family.transfer.decline');
    Route::post('/mascota/{pet}/traspaso', [PostOwnershipController::class, 'store'])->middleware('permission:transfer post ownership')->name('pet.ownership.store');
    Route::delete('/mascota/{pet}/traspaso/{offer}', [PostOwnershipController::class, 'cancel'])->middleware('permission:transfer post ownership')->name('pet.ownership.cancel');
    Route::post('/mascota/{pet}/traspaso/{offer}/aceptar', [PostOwnershipController::class, 'accept'])->name('pet.ownership.accept');
    Route::post('/mascota/{pet}/traspaso/{offer}/rechazar', [PostOwnershipController::class, 'decline'])->name('pet.ownership.decline');
});
Route::get('/mascota/{pet}/caminatas/carta', [SearchWalkLetterController::class, 'show'])->name('pet.search-walks.letter');
Route::get('/mascota/{pet}/caminatas/carta/descargar', [SearchWalkLetterController::class, 'download'])->name('pet.search-walks.letter.download');
Route::post('/mascota/{pet}/huellar', [HuellarFetchController::class, 'execute'])->name('pet.huellar.fetch');
Route::put('/mascota/{pet}/huellar', [HuellarEditController::class, 'update'])->name('pet.huellar.update');
Route::post('/mascota/{pet}/huellar/patch', [HuellarPatchController::class, 'apply'])->name('pet.huellar.patch');
Route::post('/mascota/{pet}/generar-seo', [GeneratePetSeoController::class, 'execute'])->name('pet.seo.generate');
Route::put('/mascota/{pet}/seo', [EditPetSeoController::class, 'update'])->name('pet.seo.update');
Route::get('/mascota/{pet}/completar', [PostCompletionController::class, 'show'])->middleware('auth')->name('pet.completion.show');
Route::put('/mascota/{pet}/completar/{gap}', [PostCompletionController::class, 'update'])
    ->middleware('auth')
    ->whereIn('gap', PostCompletion::GAPS)
    ->name('pet.completion.update');
Route::get('/mascota/{pet}/red-local', [PetLocalNetworkController::class, 'show'])->name('pet.local-network.show');
Route::post('/mascota/{pet}/red-local', [PetLocalNetworkController::class, 'store'])->name('pet.local-network.store');

// Signed routes for email actions (public, no auth required) - Lost pets
Route::get('/lost-pet/{pet}/renew', [RenewPostController::class, 'renewLostPet'])->name('lost-pet.renew');
Route::get('/lost-pet/{pet}/desist', [RenewPostController::class, 'desistLostPet'])->name('lost-pet.desist');

// Signed routes for email actions (public, no auth required) - Found pets
Route::get('/found-pet/{pet}/renew', [RenewPostController::class, 'renewFoundPet'])->name('found-pet.renew');
Route::get('/found-pet/{pet}/adopted', [RenewPostController::class, 'adoptedFoundPet'])->name('found-pet.adopted');

Route::get('/mascota/{pet}/imprimir', [PetPDFController::class, 'generatePDF'])->name('pet.pdf');
Route::get('/mascota/{pet}/imprimir-preview', [PetPDFController::class, 'preview'])->name('pet.pdf.preview');

Route::get('/usuarios/{username}', [PublicProfileController::class, 'show'])->name('user.profile.public');
Route::get('/usuarios/{id}', [PublicProfileController::class, 'showById'])->name('user.profile.public-by-id');

// Gatherings - Authenticated routes (must come before wildcard {gathering:slug} route)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/agrupaciones/crear', [GatheringsController::class, 'create'])->name('gatherings.create');
    Route::post('/agrupaciones', [GatheringsController::class, 'store'])->name('gatherings.store');

    Route::middleware('can:manageGathering,gathering')->group(function () {
        Route::get('/agrupaciones/{gathering:slug}/editar', [GatheringsController::class, 'edit'])->name('gatherings.edit');
        Route::put('/agrupaciones/{gathering:slug}', [GatheringsController::class, 'update'])->name('gatherings.update');
        Route::delete('/agrupaciones/{gathering:slug}', [GatheringsController::class, 'destroy'])->name('gatherings.destroy');

        // Member management
        Route::get('/agrupaciones/{gathering:slug}/miembros', [GatheringMembersController::class, 'index'])->name('gatherings.members.index');
        Route::post('/agrupaciones/{gathering:slug}/miembros', [GatheringMembersController::class, 'store'])->name('gatherings.members.store');
        Route::delete('/agrupaciones/{gathering:slug}/miembros/{user}', [GatheringMembersController::class, 'destroy'])->name('gatherings.members.destroy');
        Route::put('/agrupaciones/{gathering:slug}/miembros/{user}/role', [GatheringMembersController::class, 'updateRole'])->name('gatherings.members.updateRole');

        // Browse lost pets
        Route::get('/agrupaciones/{gathering:slug}/casos-disponibles', [GatheringsController::class, 'availableLostPets'])->name('gatherings.available-lost-pets');
        Route::get('/agrupaciones/{gathering:slug}/casos-disponibles/encontrados', [GatheringsController::class, 'availableFoundPets'])->name('gatherings.available-found-pets');

        // Admin dashboard
        Route::get('/agrupaciones/{gathering:slug}/panel', [GatheringsController::class, 'dashboard'])->name('gatherings.dashboard');
    });

    // Sharing our Instagram posts as a collaborator (gathering admins and staff)
    Route::middleware('can:manageInstagram,gathering')->group(function () {
        Route::get('/agrupaciones/{gathering:slug}/instagram', [GatheringInstagramController::class, 'edit'])->name('gatherings.instagram.edit');
        Route::put('/agrupaciones/{gathering:slug}/instagram', [GatheringInstagramController::class, 'update'])->name('gatherings.instagram.update');
        Route::post('/agrupaciones/{gathering:slug}/instagram/reactivar', [GatheringInstagramController::class, 'resume'])->name('gatherings.instagram.resume');
    });

    // Lost pet assignments (available to gathering admins and pet owners)
    Route::post('/agrupaciones/{gathering:slug}/mascotas-perdidas/{lostPet}', [GatheringLostPetController::class, 'attach'])->name('gatherings.lost-pets.attach');
    Route::delete('/agrupaciones/{gathering:slug}/mascotas-perdidas/{lostPet}', [GatheringLostPetController::class, 'detach'])->name('gatherings.lost-pets.detach');
    Route::put('/agrupaciones/{gathering:slug}/mascotas-perdidas/{lostPet}/estado', [GatheringLostPetController::class, 'updateStatus'])->name('gatherings.lost-pets.update-status');

    // Found pet assignments (available to gathering admins and the family running the post)
    Route::post('/agrupaciones/{gathering:slug}/mascotas-encontradas/{foundPet}', [GatheringFoundPetController::class, 'attach'])->name('gatherings.found-pets.attach');
    Route::delete('/agrupaciones/{gathering:slug}/mascotas-encontradas/{foundPet}', [GatheringFoundPetController::class, 'detach'])->name('gatherings.found-pets.detach');
    Route::put('/agrupaciones/{gathering:slug}/mascotas-encontradas/{foundPet}/estado', [GatheringFoundPetController::class, 'updateStatus'])->name('gatherings.found-pets.update-status');
});

// Gatherings - Public show route (must come AFTER specific routes like /crear, /editar, etc)
Route::get('/agrupaciones/{gathering:slug}', [GatheringsController::class, 'show'])->name('gatherings.show');

Route::get('/panel', [UserDashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::permanentRedirect('/admin', '/panel');

Route::middleware(['auth', 'verified'])->prefix('/admin')->group(function () {

    Route::get('/perfil/editar', [UserProfileController::class, 'edit'])->name('user.profile.edit');
    Route::put('/perfil', [UserProfileController::class, 'update'])->name('user.profile.update');
    Route::put('/perfil/boletines', [NewsletterPreferencesController::class, 'update'])->name('newsletter.preferences.update');

    Route::get('/panel', [DashboardController::class, 'index'])->name('admin.dashboard');

    // Consola de moderación del proceso de coincidencias.
    Route::middleware('permission:manage posts')->group(function () {
        Route::get('/repaso/reservados', [CaseReviewSparesController::class, 'index'])->name('admin.case-review-spares.index');
        Route::post('/repaso/reservados/{caseReviewSpare}/rescatar', [CaseReviewSparesController::class, 'promote'])->name('admin.case-review-spares.promote');
        Route::post('/repaso/reservados/{caseReviewSpare}/cerrar', [CaseReviewSparesController::class, 'dismiss'])->name('admin.case-review-spares.dismiss');
        Route::get('/coincidencias', [AdminMatchCaseController::class, 'index'])->name('admin.match-cases.index');
        Route::get('/coincidencias/{matchCase}', [AdminMatchCaseController::class, 'show'])->name('admin.match-cases.show');
        Route::post('/coincidencias/comparativa/{petComparison}/habilitar', [AdminMatchCaseController::class, 'promote'])->name('admin.match-cases.promote');
        Route::post('/coincidencias/{matchCase}/reencuentro', [AdminMatchCaseController::class, 'finalize'])->name('admin.match-cases.finalize');
        Route::post('/coincidencias/{matchCase}/reencuentro/rechazar', [AdminMatchCaseController::class, 'rejectReunion'])->name('admin.match-cases.reject-reunion');
        Route::post('/coincidencias/{matchCase}/reabrir', [AdminMatchCaseController::class, 'reopen'])->name('admin.match-cases.reopen');
        Route::post('/coincidencias/{matchCase}/cancelar', [AdminMatchCaseController::class, 'cancel'])->name('admin.match-cases.cancel');
        Route::post('/coincidencias/{matchCase}/whatsapp', [AdminMatchCaseController::class, 'storeWhatsappGroup'])->name('admin.match-cases.whatsapp');
        Route::post('/coincidencias/{matchCase}/participantes/{participant}/respuesta', [AdminMatchCaseController::class, 'decide'])->name('admin.match-cases.decide');
        Route::post('/coincidencias/{matchCase}/participantes/{participant}/revocar', [AdminMatchCaseController::class, 'revokeToken'])->name('admin.match-cases.revoke-token');
        Route::post('/coincidencias/{matchCase}/datos-contacto', [AdminMatchCaseController::class, 'toggleContacts'])->name('admin.match-cases.contacts');
        Route::post('/mascota/{pet}/contacto-por-equipo', [ContactViaTeamController::class, 'toggle'])->name('admin.pets.contact-via-team');

        Route::get('/chequeos', [PetCheckinController::class, 'index'])->name('admin.checkins.index');
        Route::get('/informe-casos', [CaseBriefingController::class, 'create'])->name('admin.case-briefing.create');
        Route::get('/informe-casos/imprimir', [CaseBriefingController::class, 'show'])->name('admin.case-briefing.show');
        Route::get('/recompensas', [RewardsController::class, 'index'])->name('admin.rewards.index');
    });

    // Listas de revisión: pares que el equipo arma y envía a las familias.
    Route::middleware('permission:manage lists')->group(function () {
        Route::get('/listas', [ReviewListsController::class, 'index'])->name('admin.review-lists.index');
        Route::get('/listas/crear', [ReviewListsController::class, 'create'])->name('admin.review-lists.create');
        Route::post('/listas', [ReviewListsController::class, 'store'])->name('admin.review-lists.store');
        Route::post('/listas/pares', [ReviewListEntriesController::class, 'store'])->name('admin.review-lists.entries.store');
        Route::post('/listas/mascota/{pet}', [ReviewListsController::class, 'storeForPet'])->name('admin.review-lists.store-for-pet');
        Route::get('/listas/{reviewList}', [ReviewListsController::class, 'show'])->name('admin.review-lists.show');
        Route::put('/listas/{reviewList}', [ReviewListsController::class, 'update'])->name('admin.review-lists.update');
        Route::delete('/listas/{reviewList}', [ReviewListsController::class, 'destroy'])->name('admin.review-lists.destroy');
        Route::delete('/listas/{reviewList}/pares/{entry}', [ReviewListEntriesController::class, 'destroy'])->scopeBindings()->name('admin.review-lists.entries.destroy');
        Route::post('/listas/{reviewList}/enviar', [ReviewListRecipientsController::class, 'send'])->name('admin.review-lists.send');
        Route::post('/listas/{reviewList}/enviar-todos', [ReviewListRecipientsController::class, 'sendAll'])->name('admin.review-lists.send-all');
        Route::post('/listas/{reviewList}/enlace', [ReviewListRecipientsController::class, 'link'])->name('admin.review-lists.link');
    });

    Route::get('/mascotas', [AdminPetsController::class, 'index'])->name('admin.pets.index');
    Route::get('/mascota/{pet}/editar', [AdminPetsController::class, 'edit'])->name('admin.pets.edit');
    Route::post('/mascota/{pet}/editar', [AdminPetsController::class, 'update'])->name('admin.pets.update');
    Route::get('/mascota/{pet}/renombrar', [RenamePetController::class, 'show'])->middleware('permission:manage posts')->name('admin.pets.rename-confirm');
    Route::post('/mascota/{pet}/renombrar', [RenamePetController::class, 'rename'])->middleware('permission:manage posts')->name('admin.pets.rename');
    Route::get('/mascota/{pet}/especie', [ChangePetSpeciesController::class, 'show'])->middleware('permission:manage posts')->name('admin.pets.species-confirm');
    Route::post('/mascota/{pet}/especie', [ChangePetSpeciesController::class, 'update'])->middleware('permission:manage posts')->name('admin.pets.species');
    Route::get('/mascota/{pet}/eliminar', [DeletePetController::class, 'show'])->middleware('permission:manage posts')->name('admin.pets.destroy-confirm');
    Route::delete('/mascota/{pet}/eliminar', [DeletePetController::class, 'destroy'])->middleware('permission:manage posts')->name('admin.pets.destroy');
    Route::get('/mascotas/verificacion', [PetVerificationController::class, 'index'])->name('admin.pets.verification.index');
    Route::get('/mascota/{pet}/verificacion', [PetVerificationController::class, 'edit'])->name('admin.pets.verification.edit');
    Route::post('/mascota/{pet}/verificacion', [PetVerificationController::class, 'update'])->name('admin.pets.verification.update');
    Route::get('/mascotas/triage', [PetTriageController::class, 'index'])->name('admin.pets.triage.index');
    Route::patch('/mascota/{pet}/triage', [PetTriageController::class, 'patch'])->name('admin.pets.triage.patch');
    Route::post('/mascota/{pet}/triage/ia', [PetTriageController::class, 'complete'])->name('admin.pets.triage.complete');
    Route::get('/mascota/{pet}/fotos/validacion', [PetPhotoValidationController::class, 'edit'])->name('admin.pets.photo-validation.edit');
    Route::post('/mascota/{pet}/fotos/invalidar', [PetPhotoValidationController::class, 'invalidate'])->name('admin.pets.photo-validation.invalidate');
    Route::post('/mascota/{pet}/fotos/aprobar', [PetPhotoValidationController::class, 'approve'])->name('admin.pets.photo-validation.approve');
    Route::post('/mascota/{pet}/chequeo', [PetCheckinController::class, 'send'])
        ->middleware(['permission:manage posts', 'throttle:bulk-email'])
        ->name('admin.pets.checkin.send');
    Route::get('/mascota/{pet}/avistamiento/agregar', [LostPetSightseeingController::class, 'create'])->name('admin.pets.sightseeing.create');
    Route::post('/mascota/{pet}/avistamiento', [LostPetSightseeingController::class, 'store'])->name('admin.pets.sightseeing.store');
    Route::get('/formularios', [AdminSubmissionsController::class, 'index'])->name('admin.submissions.index');

    Route::get('/avistamientos-rapidos', [QuickSightingsController::class, 'index'])->name('admin.quick-sightings.index');
    Route::get('/avistamientos-rapidos/{formSubmission}', [QuickSightingsController::class, 'show'])->name('admin.quick-sightings.show');
    Route::delete('/avistamientos-rapidos/{formSubmission}', [QuickSightingsController::class, 'destroy'])->name('admin.quick-sightings.destroy');
    Route::post('/avistamientos-rapidos/{formSubmission}/generar', [QuickSightingsController::class, 'generateQuickSightseeing'])->name('admin.quick-sightings.generate');

    Route::get('/avistamientos-rapidos/{formSubmission}/vincular', [QuickSightseeingLinkController::class, 'create'])->name('admin.quick-sightings.link.create');
    Route::post('/avistamientos-rapidos/{formSubmission}/vincular', [QuickSightseeingLinkController::class, 'store'])->name('admin.quick-sightings.link.store');
    Route::delete('/avistamientos-rapidos/{formSubmission}/vincular', [QuickSightseeingLinkController::class, 'destroy'])->name('admin.quick-sightings.link.destroy');

    Route::patch('/avistamientos-rapidos/{formSubmission}/ubicacion', [QuickSightseeingLocationController::class, 'update'])->name('admin.quick-sightings.location.update');

    Route::patch('/avistamientos-rapidos/{formSubmission}/visibilidad', [QuickSightseeingVisibilityController::class, 'update'])->name('admin.quick-sightings.visibility.update');
    Route::post('/avistamientos-rapidos/{formSubmission}/aprobar', [QuickSightseeingReviewController::class, 'approve'])->name('admin.quick-sightings.review.approve');
    Route::post('/avistamientos-rapidos/{formSubmission}/rechazar', [QuickSightseeingReviewController::class, 'reject'])->name('admin.quick-sightings.review.reject');

    Route::post('/avistamientos-rapidos/{formSubmission}/huellar', [QuickSightseeingHuellarController::class, 'fetch'])->name('admin.quick-sightings.huellar.fetch');
    Route::put('/avistamientos-rapidos/{formSubmission}/huellar', [QuickSightseeingHuellarController::class, 'update'])->name('admin.quick-sightings.huellar.update');

    Route::post('/avistamientos-rapidos/{formSubmission}/procesar', [QuickSightseeingProcessController::class, 'process'])->name('admin.quick-sightings.process');
    Route::post('/avistamientos-rapidos/{formSubmission}/reencuentro/{petSightseeing}', [QuickSightseeingReunionController::class, 'store'])->name('admin.quick-sightings.reunion');

    Route::get('/motor-comparaciones', [AdminSightseeingsController::class, 'index'])->name('admin.sightseeings.index');
    Route::get('/motor-comparaciones/{id}', [AdminSightseeingsController::class, 'show'])->name('admin.sightseeings.show');
    Route::delete('/motor-comparaciones/{id}', [AdminSightseeingsController::class, 'destroy'])->name('admin.sightseeings.destroy');

    Route::get('/busqueda-web', [WebSightingsController::class, 'index'])->name('admin.web-sightings.index');
    Route::get('/busqueda-web/consola', [WebSearchConsoleController::class, 'index'])->middleware('permission:manage posts')->name('admin.web-search-console.index');
    Route::post('/busqueda-web/consola/ejecutar', [WebSearchConsoleController::class, 'run'])->middleware('permission:manage posts')->name('admin.web-search-console.run');
    Route::get('/busqueda-web/ejecuciones', [WebSearchRunsController::class, 'index'])->name('admin.web-search-runs.index');
    Route::get('/busqueda-web/ejecuciones/{webSearchRun}', [WebSearchRunsController::class, 'show'])->middleware('permission:manage posts')->name('admin.web-search-runs.show');
    Route::get('/busqueda-web/imagen/{webSearchImage}', [WebSearchImageController::class, 'show'])->middleware('permission:manage posts')->name('admin.web-search-image.proxy');
    Route::get('/importaciones-instagram', [ExternalPostsController::class, 'index'])->name('admin.external-posts.index');
    Route::get('/importaciones-instagram/{externalPost}', [ExternalPostsController::class, 'show'])->name('admin.external-posts.show');
    Route::post('/importaciones-instagram/{externalPost}/reintentar', [ExternalPostsController::class, 'retry'])->middleware('permission:manage posts')->name('admin.external-posts.retry');
    Route::post('/importaciones-instagram/{externalPost}/refinar', [ExternalPostsController::class, 'refine'])->middleware('permission:manage posts')->name('admin.external-posts.refine');

    Route::post('/busqueda-web/{webSighting}/confirmar', [WebSightingsController::class, 'confirm'])->name('admin.web-sightings.confirm');
    Route::post('/busqueda-web/{webSighting}/descartar', [WebSightingsController::class, 'reject'])->name('admin.web-sightings.reject');

    Route::get('/oraciones', [PrayersListController::class, 'index'])->name('prayers-list.index');

    // Admin - Gatherings
    Route::get('/agrupaciones', [AdminGatheringsController::class, 'index'])->name('admin.gatherings.index');
    Route::post('/agrupaciones/{gathering}/verify', [AdminGatheringsController::class, 'verify'])->name('admin.gatherings.verify');

    Route::get('/formularios/{formSubmission}/editar', [EditSubmissionController::class, 'edit'])->middleware('permission:system')->name('admin.submissions.edit');
    Route::put('/formularios/{formSubmission}/editar', [EditSubmissionController::class, 'update'])->middleware('permission:system')->name('admin.submissions.update');
    Route::post('/formularios/{formSubmission}/reprocesar', ReprocessSubmissionController::class)->middleware('permission:system')->name('admin.submissions.reprocess');
    Route::get('/formularios/{formSubmission}/especie', [ChangeSubmissionSpeciesController::class, 'show'])->middleware('permission:manage posts')->name('admin.submissions.species-confirm');
    Route::post('/formularios/{formSubmission}/especie', [ChangeSubmissionSpeciesController::class, 'update'])->middleware('permission:manage posts')->name('admin.submissions.species');

    Route::get('/formularios/{formSubmission}/eliminar', [DeleteSubmissionController::class, 'show'])->name('admin.submissions.destroy-form');
    Route::delete('/formularios/{formSubmission}/eliminar', [DeleteSubmissionController::class, 'destroy'])->name('admin.submissions.destroy');

    Route::get('/formularios/reencuentros', [ReunitedManagementController::class, 'index'])->name('admin.reunited.index');
    Route::post('/formularios/reencuentros/{formSubmission}', [ReunitedManagementController::class, 'process'])->name('admin.reunited.process');

    Route::get('/sistema/busquedas-por-foto', [AdminPhotoLookupsController::class, 'index'])->middleware('permission:system')->name('admin.photo-lookups.index');
    Route::post('/sistema/busquedas-por-foto/{photoLookup}/notificar', [AdminPhotoLookupsController::class, 'notify'])->middleware('permission:system')->name('admin.photo-lookups.notify');
    Route::middleware('permission:system')->group(function () {
        Route::get('/sistema/intercambio', [AdminExchangePartnersController::class, 'index'])->name('admin.exchange-partners.index');
        Route::post('/sistema/intercambio/recepcion', [AdminExchangeInboundCasesController::class, 'settings'])->name('admin.exchange-inbound.settings');
        Route::post('/sistema/intercambio/recibidos/{inboundCase}/aprobar', [AdminExchangeInboundCasesController::class, 'approve'])->name('admin.exchange-inbound.approve');
        Route::post('/sistema/intercambio/recibidos/{inboundCase}/rechazar', [AdminExchangeInboundCasesController::class, 'reject'])->name('admin.exchange-inbound.reject');
        Route::post('/sistema/intercambio/recibidos/{inboundCase}/restaurar', [AdminExchangeInboundCasesController::class, 'restore'])->name('admin.exchange-inbound.restore');
        Route::post('/sistema/intercambio/recibidos/{inboundCase}/avisar/{comparison}', [AdminExchangeInboundCasesController::class, 'sendMatch'])->name('admin.exchange-inbound.send-match');
        Route::get('/sistema/intercambio/{exchangePartner}', [AdminExchangePartnersController::class, 'show'])->name('admin.exchange-partners.show');
        Route::post('/sistema/intercambio/{exchangePartner}/publicacion', [AdminExchangeInboundCasesController::class, 'partner'])->name('admin.exchange-inbound.partner');
        Route::post('/sistema/intercambio/{exchangePartner}/aprobar', [AdminExchangePartnersController::class, 'approve'])->name('admin.exchange-partners.approve');
        Route::post('/sistema/intercambio/{exchangePartner}/pausar', [AdminExchangePartnersController::class, 'pause'])->name('admin.exchange-partners.pause');
        Route::post('/sistema/intercambio/{exchangePartner}/revocar', [AdminExchangePartnersController::class, 'revoke'])->name('admin.exchange-partners.revoke');
        Route::post('/sistema/intercambio/coincidencias/{proposal}', [AdminExchangePartnersController::class, 'resolveProposal'])->name('admin.exchange-partners.proposals.resolve');
    });
    Route::get('/sistema/busquedas-rapidas', [AdminQuickSearchesController::class, 'index'])->middleware('permission:system')->name('admin.quick-searches.index');
    Route::put('/sistema/busquedas-rapidas/ajustes', [AdminQuickSearchesController::class, 'updateSettings'])->middleware('permission:system')->name('admin.quick-searches.settings');
    Route::get('/sistema/busquedas-rapidas/{quickSearch}', [AdminQuickSearchesController::class, 'show'])->middleware('permission:system')->name('admin.quick-searches.show');

    Route::middleware('permission:system')->group(function () {
        Route::get('/sistema/vitrinas-coincidencias', [AdminMatchingShowcasesController::class, 'index'])->name('admin.matching-showcases.index');
        Route::post('/sistema/vitrinas-coincidencias', [AdminMatchingShowcasesController::class, 'store'])->name('admin.matching-showcases.store');
        Route::post('/sistema/vitrinas-coincidencias/{matchingShowcase}/reconstruir', [AdminMatchingShowcasesController::class, 'rebuild'])->name('admin.matching-showcases.rebuild');
        Route::patch('/sistema/vitrinas-coincidencias/{matchingShowcase}', [AdminMatchingShowcasesController::class, 'update'])->name('admin.matching-showcases.update');
        Route::delete('/sistema/vitrinas-coincidencias/{matchingShowcase}', [AdminMatchingShowcasesController::class, 'destroy'])->name('admin.matching-showcases.destroy');
    });

    // Familias de avisos: co-gestores, invitaciones y su historial.
    Route::middleware('permission:manage posts')->group(function () {
        Route::get('/familias', [FamiliesAdminController::class, 'index'])->name('admin.families.index');
        Route::get('/familias/{type}/{id}', [FamiliesAdminController::class, 'show'])->whereIn('type', ['perdido', 'encontrado'])->whereNumber('id')->name('admin.families.show');
        Route::delete('/familias/{type}/{id}/miembros/{member}', [FamiliesAdminController::class, 'removeMember'])->whereIn('type', ['perdido', 'encontrado'])->whereNumber('id')->name('admin.families.members.remove');
        Route::delete('/familias/{type}/{id}/invitaciones/{invitation}', [FamiliesAdminController::class, 'revokeInvitation'])->whereIn('type', ['perdido', 'encontrado'])->whereNumber('id')->name('admin.families.invitations.revoke');
    });

    // Archivos de calcos para imprenta: pedidos de acceso y bloqueos.
    Route::middleware('permission:manage calco downloads')->group(function () {
        Route::redirect('/calcos', '/admin/calcos/solicitudes')->name('admin.calcos.index');
        Route::get('/calcos/resumen', [CalcoSummaryAdminController::class, 'index'])->name('admin.calcos.summary');
        Route::put('/calcos/resumen/ajustes', [CalcoSummaryAdminController::class, 'updateSettings'])->middleware('permission:system')->name('admin.calcos.summary.settings');
        Route::get('/calcos/paquetes', [CalcoPackagesAdminController::class, 'index'])->name('admin.calcos.packages.index');
        Route::get('/calcos/difusion', [CalcoDifusionAdminController::class, 'index'])->name('admin.calcos.difusion.index');
        Route::post('/calcos/difusion/locales/{calcoVenue}/agradecido', [CalcoDifusionAdminController::class, 'thank'])->name('admin.calcos.difusion.venues.thank');
        Route::post('/calcos/difusion/locales/{calcoVenue}/ocultar', [CalcoDifusionAdminController::class, 'hide'])->name('admin.calcos.difusion.venues.hide');
        Route::delete('/calcos/difusion/locales/{calcoVenue}', [CalcoDifusionAdminController::class, 'destroy'])->name('admin.calcos.difusion.venues.destroy');
        Route::get('/calcos/modelos', [CalcoModelsAdminController::class, 'index'])->name('admin.calcos.models.index');
        Route::get('/calcos/modelos/crear', [CalcoModelsAdminController::class, 'create'])->name('admin.calcos.models.create');
        Route::post('/calcos/modelos', [CalcoModelsAdminController::class, 'store'])->name('admin.calcos.models.store');
        Route::get('/calcos/modelos/{calcoModel}', [CalcoModelsAdminController::class, 'edit'])->name('admin.calcos.models.edit');
        Route::put('/calcos/modelos/{calcoModel}', [CalcoModelsAdminController::class, 'update'])->name('admin.calcos.models.update');
        Route::post('/calcos/modelos/{calcoModel}/maestro', [CalcoModelsAdminController::class, 'upload'])->name('admin.calcos.models.upload');
        Route::post('/calcos/modelos/{calcoModel}/publicar', [CalcoModelsAdminController::class, 'publish'])->name('admin.calcos.models.publish');
        Route::delete('/calcos/modelos/{calcoModel}/publicar', [CalcoModelsAdminController::class, 'unpublish'])->name('admin.calcos.models.unpublish');
        Route::get('/calcos/solicitudes', [CalcoAccessRequestsAdminController::class, 'index'])->name('admin.calcos.requests.index');
        Route::post('/calcos/solicitudes/{calcoAccessRequest}/aprobar', [CalcoAccessRequestsAdminController::class, 'approve'])->name('admin.calcos.requests.approve');
        Route::post('/calcos/solicitudes/{calcoAccessRequest}/rechazar', [CalcoAccessRequestsAdminController::class, 'reject'])->name('admin.calcos.requests.reject');
        Route::post('/calcos/bloqueos/{user}', [CalcoAccessBlocksAdminController::class, 'store'])->name('admin.calcos.blocks.store');
        Route::delete('/calcos/bloqueos/{user}', [CalcoAccessBlocksAdminController::class, 'destroy'])->name('admin.calcos.blocks.destroy');
        Route::post('/calcos/paquetes/{calcoPackage}/revocar', [CalcoPackagesAdminController::class, 'revoke'])->name('admin.calcos.packages.revoke');
    });

    Route::middleware('permission:manage reputation')->group(function () {
        Route::get('/sistema/reputacion', [ReputationAdminController::class, 'index'])->name('admin.reputation.index');
        Route::put('/sistema/reputacion/ajustes', [ReputationAdminController::class, 'updateSettings'])->middleware('permission:system')->name('admin.reputation.settings');
        Route::get('/sistema/reputacion/{user}', [ReputationAdminController::class, 'show'])->name('admin.reputation.show');
        Route::post('/sistema/reputacion/{user}/senales', [ReputationAdminController::class, 'storeEvent'])->name('admin.reputation.events.store');
        Route::post('/sistema/reputacion/{user}/senales/{event}/anular', [ReputationAdminController::class, 'voidEvent'])->name('admin.reputation.events.void');
        Route::post('/sistema/reputacion/{user}/fijar', [ReputationAdminController::class, 'pin'])->name('admin.reputation.pin');
        Route::delete('/sistema/reputacion/{user}/fijar', [ReputationAdminController::class, 'unpin'])->name('admin.reputation.unpin');
        Route::post('/sistema/reputacion/{user}/recalcular', [ReputationAdminController::class, 'refresh'])->name('admin.reputation.refresh');
    });

    Route::middleware('permission:system')->group(function () {
        Route::get('/sistema/intake', [UserIntakeAdminController::class, 'index'])->name('admin.intake.index');
        Route::get('/sistema/intake/exportar', [UserIntakeAdminController::class, 'export'])->name('admin.intake.export');
        Route::put('/sistema/intake/ajustes', [UserIntakeAdminController::class, 'updateSettings'])->name('admin.intake.settings');
        Route::post('/sistema/intake/seguimiento', [UserIntakeAdminController::class, 'sendFollowups'])->name('admin.intake.followups');
        Route::get('/sistema/api', [ApiRequestsController::class, 'index'])->name('admin.system.api.index');
        Route::get('/sistema/api/pedidos', [ApiRequestsController::class, 'requests'])->name('admin.system.api.requests');
        Route::get('/sistema/api/pedidos/{apiRequest}', [ApiRequestsController::class, 'show'])->name('admin.system.api.show');
        Route::put('/sistema/api/ajustes', [ApiRequestsController::class, 'updateSettings'])->name('admin.system.api.settings');
        Route::get('/sistema/archivo', [PetPostTombstonesController::class, 'index'])->name('admin.system.tombstones.index');
        Route::get('/sistema/archivo/{tombstone}/foto', [PetPostTombstonesController::class, 'photo'])->name('admin.system.tombstones.photo');
        Route::put('/sistema/archivo/ajustes', [PetPostTombstonesController::class, 'updateSettings'])->name('admin.system.tombstones.settings');
    });

    Route::get('/sistema/avisos', [GeneralNotificationsController::class, 'index'])->middleware('permission:system')->name('admin.general-notifications.index');
    Route::post('/sistema/avisos', [GeneralNotificationsController::class, 'store'])->middleware('permission:system')->name('admin.general-notifications.store');
    Route::delete('/sistema/avisos/{generalNotification}', [GeneralNotificationsController::class, 'destroy'])->middleware('permission:system')->name('admin.general-notifications.destroy');

    Route::get('/sistema/anuncios', [AnnouncementsController::class, 'index'])->name('system.announcements.index');
    Route::post('/sistema/anuncios', [AnnouncementsController::class, 'store'])->name('system.announcements.store');
    Route::get('/sistema/anuncios/{announcement}/editar', [AnnouncementsController::class, 'edit'])->name('system.announcements.edit');
    Route::post('/sistema/anuncios/{announcement}/actualziar', [AnnouncementsController::class, 'update'])->name('system.announcements.update');

    Route::get('/sistema/comparaciones/umbrales', [MatchingSettingsController::class, 'index'])->name('admin.matching.index');
    Route::put('/sistema/comparaciones/umbrales', [MatchingSettingsController::class, 'update'])->name('admin.matching.update');

    Route::get('/sistema/instagram', [InstagramPublishingController::class, 'index'])->middleware('permission:system')->name('admin.instagram.index');
    Route::post('/sistema/instagram', [InstagramPublishingController::class, 'store'])->middleware('permission:system')->name('admin.instagram.store');
    Route::get('/sistema/instagram/foto', [InstagramPublishingController::class, 'photo'])->middleware('permission:system')->name('admin.instagram.photo');
    Route::post('/sistema/instagram/descartar', [InstagramPublishingController::class, 'dismiss'])->middleware('permission:system')->name('admin.instagram.dismiss');
    Route::post('/sistema/instagram/{instagramPost}/borrado', [InstagramPublishingController::class, 'removed'])->middleware('permission:system')->name('admin.instagram.removed');
    Route::middleware('permission:system')->group(function () {
        Route::post('/sistema/instagram/programar', [InstagramScheduleController::class, 'batch'])->name('admin.instagram.schedule.batch');
        Route::post('/sistema/instagram/programacion', [InstagramScheduleController::class, 'settings'])->name('admin.instagram.schedule.settings');
        Route::post('/sistema/instagram/programadas/reacomodar', [InstagramScheduleController::class, 'repack'])->name('admin.instagram.schedule.repack');
        Route::post('/sistema/instagram/programadas/{instagramPost}/editar', [InstagramScheduleController::class, 'update'])->name('admin.instagram.schedule.update');
        Route::post('/sistema/instagram/programadas/{instagramPost}/mover', [InstagramScheduleController::class, 'move'])->name('admin.instagram.schedule.move');
        Route::post('/sistema/instagram/programadas/{instagramPost}/fijar', [InstagramScheduleController::class, 'pin'])->name('admin.instagram.schedule.pin');
        Route::post('/sistema/instagram/programadas/{instagramPost}/soltar', [InstagramScheduleController::class, 'unpin'])->name('admin.instagram.schedule.unpin');
        Route::post('/sistema/instagram/programadas/{instagramPost}/ahora', [InstagramScheduleController::class, 'now'])->name('admin.instagram.schedule.now');
        Route::post('/sistema/instagram/programadas/{instagramPost}/reprogramar', [InstagramScheduleController::class, 'retry'])->name('admin.instagram.schedule.retry');
        Route::delete('/sistema/instagram/programadas/{instagramPost}', [InstagramScheduleController::class, 'destroy'])->name('admin.instagram.schedule.destroy');
    });

    Route::get('/sistema/app-movil', [MobileAppSettingsController::class, 'index'])->middleware('permission:system')->name('admin.mobile-app.index');
    Route::get('/sistema/app-movil/estadisticas', AdminAppStatsController::class)->middleware('permission:system')->name('admin.mobile-app.stats');
    Route::middleware('permission:moderate app content')->prefix('/app-movil/denuncias')->name('admin.app-reports.')->group(function () {
        Route::get('/', [AppReportsController::class, 'index'])->name('index');
        Route::get('/{report}', [AppReportsController::class, 'show'])->name('show');
        Route::get('/{report}/foto/{n}', [AppReportsController::class, 'photo'])->whereNumber('n')->name('photo');
        Route::post('/{report}/quitar', [AppReportsController::class, 'remove'])->name('remove');
        Route::post('/{report}/descartar', [AppReportsController::class, 'dismiss'])->name('dismiss');
    });
    Route::put('/sistema/app-movil', [MobileAppSettingsController::class, 'update'])->middleware('permission:system')->name('admin.mobile-app.update');

    Route::get('/sistema/velitas', [VelitaSettingsController::class, 'index'])->middleware('permission:system')->name('admin.velitas.index');
    Route::put('/sistema/velitas', [VelitaSettingsController::class, 'update'])->middleware('permission:system')->name('admin.velitas.update');

    Route::get('/sistema/push', [PushSettingsController::class, 'index'])->middleware('permission:system')->name('admin.push.index');
    Route::put('/sistema/push', [PushSettingsController::class, 'update'])->middleware('permission:system')->name('admin.push.update');
    Route::post('/sistema/push/prueba', [PushSettingsController::class, 'test'])->middleware('permission:system')->name('admin.push.test');

    Route::get('/sistema/publicacion-rapida', [QuickPostSettingsController::class, 'index'])->middleware('permission:system')->name('admin.quick-post.index');
    Route::put('/sistema/publicacion-rapida', [QuickPostSettingsController::class, 'update'])->middleware('permission:system')->name('admin.quick-post.update');
    Route::get('/sistema/seguimiento-avistajes', [QuickSightingSettingsController::class, 'index'])->middleware('permission:system')->name('admin.quick-sighting-settings.index');
    Route::put('/sistema/seguimiento-avistajes', [QuickSightingSettingsController::class, 'update'])->middleware('permission:system')->name('admin.quick-sighting-settings.update');
    Route::get('/sistema/senas', [PetFeatureSettingsController::class, 'index'])->middleware('permission:system')->name('admin.pet-features.settings');
    Route::put('/sistema/senas', [PetFeatureSettingsController::class, 'update'])->middleware('permission:system')->name('admin.pet-features.settings.update');
    Route::get('/senas/buscar', [PetFeatureSearchController::class, 'index'])->middleware('permission:view private pet details')->name('admin.pet-features.search');
    Route::get('/mascota/{pet}/senas', [PetFeaturesController::class, 'show'])->middleware('permission:view private pet details')->name('admin.pet-features.show');
    Route::post('/mascota/{pet}/senas/extraer', [PetFeaturesController::class, 'extract'])->middleware('permission:manage pet features')->name('admin.pet-features.extract');
    Route::post('/mascota/{pet}/senas', [PetFeaturesController::class, 'store'])->middleware('permission:manage pet features')->name('admin.pet-features.store');
    Route::patch('/senas/{petFeature}', [PetFeaturesController::class, 'update'])->middleware('permission:manage pet features')->name('admin.pet-features.update');

    Route::get('/sistema/comunidad', [CommunitySettingsController::class, 'index'])->name('admin.community.index');
    Route::put('/sistema/comunidad', [CommunitySettingsController::class, 'update'])->name('admin.community.update');

    Route::get('/sistema/boletines', [NewsletterSettingsController::class, 'index'])->name('admin.newsletter.index');
    Route::put('/sistema/boletines', [NewsletterSettingsController::class, 'update'])->name('admin.newsletter.update');

    Route::get('/sistema/instructivos-previos', [AdminPetInstructionsController::class, 'index'])->name('admin.pet-instructions.index');
    Route::get('/sistema/instructivos-previos/crear', [AdminPetInstructionsController::class, 'create'])->name('admin.pet-instructions.create');
    Route::post('/sistema/instructivos-previos', [AdminPetInstructionsController::class, 'store'])->name('admin.pet-instructions.store');
    Route::get('/sistema/instructivos-previos/{petInstruction}/editar', [AdminPetInstructionsController::class, 'edit'])->name('admin.pet-instructions.edit');
    Route::put('/sistema/instructivos-previos/{petInstruction}', [AdminPetInstructionsController::class, 'update'])->name('admin.pet-instructions.update');
    Route::delete('/sistema/instructivos-previos/{petInstruction}', [AdminPetInstructionsController::class, 'destroy'])->name('admin.pet-instructions.destroy');

    Route::get('/sistema/preguntas-frecuentes', [FaqController::class, 'index'])->name('admin.faqs.index');
    Route::get('/sistema/preguntas-frecuentes/crear', [FaqController::class, 'create'])->name('admin.faqs.create');
    Route::post('/sistema/preguntas-frecuentes', [FaqController::class, 'store'])->name('admin.faqs.store');
    Route::get('/sistema/preguntas-frecuentes/{faq}/editar', [FaqController::class, 'edit'])->name('admin.faqs.edit');
    Route::put('/sistema/preguntas-frecuentes/{faq}', [FaqController::class, 'update'])->name('admin.faqs.update');
    Route::delete('/sistema/preguntas-frecuentes/{faq}', [FaqController::class, 'destroy'])->name('admin.faqs.destroy');
    Route::post('/sistema/preguntas-frecuentes/reordenar', [FaqController::class, 'reorder'])->name('admin.faqs.reorder');

    Route::middleware('permission:manage meetups')->group(function () {
        Route::get('/charlas', [AdminMeetupsController::class, 'index'])->name('admin.meetups.index');
        Route::get('/charlas/crear', [AdminMeetupsController::class, 'create'])->name('admin.meetups.create');
        Route::post('/charlas', [AdminMeetupsController::class, 'store'])->name('admin.meetups.store');
        Route::get('/charlas/{meetup}/editar', [AdminMeetupsController::class, 'edit'])->name('admin.meetups.edit');
        Route::put('/charlas/{meetup}', [AdminMeetupsController::class, 'update'])->name('admin.meetups.update');
        Route::post('/charlas/{meetup}/cancelar', [AdminMeetupsController::class, 'cancel'])->name('admin.meetups.cancel');
        Route::delete('/charlas/{meetup}', [AdminMeetupsController::class, 'destroy'])->name('admin.meetups.destroy');
        Route::get('/charlas/{meetup}/anotados', [AdminMeetupsController::class, 'attendees'])->name('admin.meetups.attendees');
        Route::get('/charlas/{meetup}/anotados.csv', [AdminMeetupsController::class, 'exportAttendees'])->name('admin.meetups.attendees.export');
    });

    // Patrocinios de zona
    Route::get('/patrocinadores', [AdminSponsorsController::class, 'index'])->name('admin.sponsors.index');
    Route::get('/patrocinadores/crear', [AdminSponsorsController::class, 'create'])->name('admin.sponsors.create');
    Route::post('/patrocinadores', [AdminSponsorsController::class, 'store'])->name('admin.sponsors.store');
    Route::get('/patrocinadores/reportes', [AdminSponsorReportsController::class, 'index'])->name('admin.sponsors.reports.index');
    Route::get('/patrocinadores/reportes/mensual.csv', [AdminSponsorReportsController::class, 'export'])->name('admin.sponsors.reports.export');
    Route::post('/patrocinadores/cache', [AdminSponsorReportsController::class, 'clearCache'])->name('admin.sponsors.cache.clear');
    Route::get('/patrocinadores/{sponsor}', [AdminSponsorsController::class, 'show'])->name('admin.sponsors.show');
    Route::get('/patrocinadores/{sponsor}/editar', [AdminSponsorsController::class, 'edit'])->name('admin.sponsors.edit');
    Route::put('/patrocinadores/{sponsor}', [AdminSponsorsController::class, 'update'])->name('admin.sponsors.update');
    Route::post('/patrocinadores/{sponsor}/verificar', [AdminSponsorsController::class, 'verify'])->name('admin.sponsors.verify');
    Route::post('/patrocinadores/{sponsor}/suspender', [AdminSponsorsController::class, 'suspend'])->name('admin.sponsors.suspend');
    Route::post('/patrocinadores/{sponsor}/reanudar', [AdminSponsorsController::class, 'resume'])->name('admin.sponsors.resume');

    Route::get('/patrocinadores/{sponsor}/contratos/crear', [AdminSponsorContractsController::class, 'create'])->name('admin.sponsors.contracts.create');
    Route::post('/patrocinadores/{sponsor}/contratos', [AdminSponsorContractsController::class, 'store'])->name('admin.sponsors.contracts.store');
    Route::get('/contratos-patrocinio/{contract}/editar', [AdminSponsorContractsController::class, 'edit'])->name('admin.sponsors.contracts.edit');
    Route::put('/contratos-patrocinio/{contract}', [AdminSponsorContractsController::class, 'update'])->name('admin.sponsors.contracts.update');
    Route::post('/contratos-patrocinio/{contract}/activar', [AdminSponsorContractsController::class, 'activate'])->name('admin.sponsors.contracts.activate');
    Route::post('/contratos-patrocinio/{contract}/suspender', [AdminSponsorContractsController::class, 'suspend'])->name('admin.sponsors.contracts.suspend');
    Route::post('/contratos-patrocinio/{contract}/reanudar', [AdminSponsorContractsController::class, 'resume'])->name('admin.sponsors.contracts.resume');
    Route::post('/contratos-patrocinio/{contract}/cancelar', [AdminSponsorContractsController::class, 'cancel'])->name('admin.sponsors.contracts.cancel');

    Route::get('/contratos-patrocinio/{contract}/piezas/crear', [AdminSponsorCreativesController::class, 'create'])->name('admin.sponsors.creatives.create');
    Route::post('/contratos-patrocinio/{contract}/piezas', [AdminSponsorCreativesController::class, 'store'])->name('admin.sponsors.creatives.store');
    Route::get('/piezas-patrocinio/{creative}/editar', [AdminSponsorCreativesController::class, 'edit'])->name('admin.sponsors.creatives.edit');
    Route::put('/piezas-patrocinio/{creative}', [AdminSponsorCreativesController::class, 'update'])->name('admin.sponsors.creatives.update');
    Route::post('/piezas-patrocinio/{creative}/aprobar', [AdminSponsorCreativesController::class, 'approve'])->name('admin.sponsors.creatives.approve');
    Route::post('/piezas-patrocinio/{creative}/rechazar', [AdminSponsorCreativesController::class, 'reject'])->name('admin.sponsors.creatives.reject');

    Route::get('/zonas', [AdminZonesController::class, 'index'])->name('admin.zones.index');
    Route::get('/zonas/crear', [AdminZonesController::class, 'create'])->name('admin.zones.create');
    Route::post('/zonas', [AdminZonesController::class, 'store'])->name('admin.zones.store');
    Route::get('/zonas/{zone}/editar', [AdminZonesController::class, 'edit'])->name('admin.zones.edit');
    Route::put('/zonas/{zone}', [AdminZonesController::class, 'update'])->name('admin.zones.update');

    Route::get('/blog', [BlogPostController::class, 'index'])->name('admin.blog.index');
    Route::get('/blog/crear', [BlogPostController::class, 'create'])->name('admin.blog.create');
    Route::post('/blog', [BlogPostController::class, 'store'])->name('admin.blog.store');
    Route::get('/blog/{blogPost}/editar', [BlogPostController::class, 'edit'])->name('admin.blog.edit');
    Route::put('/blog/{blogPost}', [BlogPostController::class, 'update'])->name('admin.blog.update');
    Route::delete('/blog/{blogPost}', [BlogPostController::class, 'destroy'])->name('admin.blog.destroy');

    Route::get('/ebooks', [AdminEbookController::class, 'index'])->name('admin.ebooks.index');
    Route::get('/ebooks/crear', [AdminEbookController::class, 'create'])->name('admin.ebooks.create');
    Route::post('/ebooks', [AdminEbookController::class, 'store'])->name('admin.ebooks.store');
    Route::get('/ebooks/{ebook}/editar', [AdminEbookController::class, 'edit'])->name('admin.ebooks.edit');
    Route::put('/ebooks/{ebook}', [AdminEbookController::class, 'update'])->name('admin.ebooks.update');
    Route::delete('/ebooks/{ebook}', [AdminEbookController::class, 'destroy'])->name('admin.ebooks.destroy');

    Route::post('/mascota/{pet}/tags', [PetTagsController::class, 'update'])->name('pet.tags.update');

    Route::post('/mascota/{pet}/enlaces', [PetLinksController::class, 'store'])->name('pets.links.store');
    Route::delete('/mascota/{pet}/enlaces/{link}', [PetLinksController::class, 'destroy'])->name('pets.links.destroy');
    Route::post('/mascota/{pet}/enlaces/reparar', [PetLinksController::class, 'repair'])->middleware('permission:system')->name('pets.links.repair');

    Route::post('/mascota/{pet}/rotar-foto', [PetPictureController::class, 'rotate'])->name('pets.rotate');
    Route::post('/mascota/{pet}/fotos', PostPhotoController::class)->name('pets.upload-images');
    Route::post('/mascota/{pet}/marca-agua', [PetPictureWatermarkController::class, 'store'])->name('pets.watermark');
    Route::post('/mascota/{pet}/regenerar-miniaturas', [PetThumbnailRegenerateController::class, 'store'])->name('pets.regenerate-thumbnails');
    Route::post('/mascota/{pet}/reparar-imagenes', [PetMediaRepairController::class, 'store'])->middleware('permission:upload pet media')->name('pets.repair-media');
    Route::post('/mascota/{pet}/busqueda-web/{intent}/alternar', [WebSearchController::class, 'toggle'])->middleware('permission:manage posts')->name('admin.pets.web-search.toggle');
    Route::post('/mascota/{pet}/busqueda-web/{intent}/frecuencia', [WebSearchController::class, 'frequency'])->middleware('permission:manage posts')->name('admin.pets.web-search.frequency');
    Route::post('/mascota/{pet}/busqueda-web/{intent}/buscar', [WebSearchController::class, 'trigger'])->middleware('permission:manage posts')->name('admin.pets.web-search.trigger');
    Route::post('/mascota/{pet}/foto-principal', [PetPrimaryPhotoController::class, 'update'])->name('admin.pets.set-primary-photo');

    // Clasificación de imágenes: qué muestra cada foto y quién puede verla.
    Route::put('/mascota/{pet}/fotos/{media}/clasificacion', [PetMediaClassificationController::class, 'update'])
        ->middleware('permission:manage pet media')
        ->name('admin.pets.media.classify');
    Route::get('/fotos/revision', [MediaReviewQueueController::class, 'index'])
        ->middleware('permission:manage pet media')
        ->name('admin.media-review.index');
    Route::post('/fotos/revision', [MediaReviewQueueController::class, 'store'])
        ->middleware('permission:manage pet media')
        ->name('admin.media-review.update');

    Route::get('/mascota/instagram-story/{pet}', PetInstagramStoryController::class)->name('admin.pets.instagram-story');
    Route::get('/mascota/{pet}/instagram-story.png', InstagramStoryDownloadController::class)->name('admin.pets.instagram-story-download');

    Route::get('/mascota/{pet}/reubicar', [PetRepositionController::class, 'edit'])->name('admin.pets.edit-location');
    Route::post('/mascota/reubicar', [PetRepositionController::class, 'update'])->name('admin.pets.reposition');

    // Journeys in flight: which cases are walking their steps and which are stuck
    Route::get('/recorridos', [AdminJourneysController::class, 'index'])->name('admin.journeys.index');
    Route::get('/recorridos/{journey}', [AdminJourneysController::class, 'show'])->name('admin.journeys.show');

    // Repairing the arc of one case, keyed by MMN so it also works before the journey exists
    Route::post('/recorridos/mascota/{pet}', [AdminJourneyMaintenanceController::class, 'store'])->name('admin.journeys.build');
    Route::post('/recorridos/mascota/{pet}/reconstruir', [AdminJourneyMaintenanceController::class, 'rebuild'])->name('admin.journeys.rebuild');
    Route::delete('/recorridos/mascota/{pet}', [AdminJourneyMaintenanceController::class, 'destroy'])->name('admin.journeys.destroy');

    Route::get('/usuarios', [AdminUsersController::class, 'index'])->name('admin.users.index');
    Route::get('/usuarios/{user}/actividad', [UserActivityController::class, 'show'])->name('admin.users.activity');
    Route::post('/usuarios/{user}/suplantar', [ImpersonationController::class, 'start'])->name('admin.users.impersonate');
    Route::patch('/usuarios/{user}/bloqueo', [UserBanController::class, 'update'])->name('admin.users.ban.update');
    Route::get('/usuarios/{user}/eliminar', [PruneBannedUserController::class, 'show'])->middleware('permission:system')->name('admin.users.prune.show');
    Route::delete('/usuarios/{user}', [PruneBannedUserController::class, 'destroy'])->middleware('permission:system')->name('admin.users.prune.destroy');
    Route::get('/sistema/lista-de-bloqueo', [BannedIdentifiersController::class, 'index'])->middleware('permission:ban users')->name('admin.banned-identifiers.index');
    Route::post('/sistema/lista-de-bloqueo', [BannedIdentifiersController::class, 'store'])->middleware('permission:ban users')->name('admin.banned-identifiers.store');
    Route::delete('/sistema/lista-de-bloqueo/{bannedIdentifier}', [BannedIdentifiersController::class, 'destroy'])->middleware('permission:ban users')->name('admin.banned-identifiers.destroy');
    Route::patch('/usuarios/{user}/cupo-gratis', [UserFreePostAllowanceController::class, 'update'])->middleware('permission:grant waiver')->name('admin.users.free-post-allowance.update');
    Route::post('/suplantar/detener', [ImpersonationController::class, 'stop'])->name('admin.impersonate.stop');

    Route::get('/contactos', [AdminContactsController::class, 'index'])->name('admin.contacts.index');
    Route::get('/contacto/{contact}/editar', [AdminContactsController::class, 'edit'])->name('admin.contacts.edit');
    Route::put('/contacto/{contact}/editar', [AdminContactsController::class, 'update'])->name('admin.contacts.update');

    Route::get('/testimonios', [AdminTestimonialsController::class, 'index'])->name('admin.testimonials.index');
    Route::get('/testimonio/{testimonial}', [AdminTestimonialsController::class, 'show'])->name('admin.testimonials.show');
    Route::get('/testimonio/{testimonial}/editar', [AdminTestimonialsController::class, 'edit'])->name('admin.testimonials.edit');
    Route::put('/testimonio/{testimonial}/editar', [AdminTestimonialsController::class, 'update'])->name('admin.testimonials.update');
    Route::delete('/testimonio/{testimonial}', [AdminTestimonialsController::class, 'destroy'])->name('admin.testimonials.destroy');
    Route::patch('/testimonio/{testimonial}/aprobar', [AdminTestimonialsController::class, 'approve'])->name('admin.testimonials.approve');
    Route::patch('/testimonio/{testimonial}/rechazar', [AdminTestimonialsController::class, 'reject'])->name('admin.testimonials.reject');

    Route::get('/buscar/mascota', [FindPetsController::class, 'index'])->name('find-pets.index');
    Route::get('/buscar/mascota/resultados', [FindPetsController::class, 'execute'])->name('find-pets.execute');

    Route::post('/mascota/{pet}/comentar', [CommentPetController::class, 'execute'])->name('pet.comment.execute');
    Route::patch('/comentario/{comment}', [UpdateCommentController::class, 'execute'])->name('comment.update');
    Route::delete('/comentario/{comment}', [DeleteCommentController::class, 'execute'])->name('comment.delete');

    Route::get('/buscar/publicacion/', [FindPostController::class, 'index'])->name('find-post.index');
    Route::get('/buscar/publicacion/resultados', [FindPostController::class, 'execute'])->name('find-post.execute');

    Route::get('/formularios/comparar', [SubmissionsDiffController::class, 'index'])->name('admin.submissions.diff.index');
    Route::get('/formularios/comparar/resultado', [SubmissionsDiffController::class, 'compare'])->name('admin.submissions.diff.compare');

    Route::middleware('permission:manage posts')->group(function () {
        Route::get('/comparativas/buscar', [PetComparisonFinderController::class, 'index'])->name('admin.comparisons.find.index');
        Route::get('/comparativas/buscar/resultado', [PetComparisonFinderController::class, 'find'])->name('admin.comparisons.find.result');
        Route::post('/comparativas/generar', [PetComparisonFinderController::class, 'trigger'])->name('admin.comparisons.trigger');
        Route::get('/comparativas/similitud-fotos', [PhotoSimilarityController::class, 'index'])->name('admin.photo-similarity.index');
        Route::post('/comparativas/similitud-fotos/calcular', [PhotoSimilarityController::class, 'trigger'])->name('admin.photo-similarity.trigger');
        Route::get('/comparativas/similitud-fotos/completa', [FullPhotoSearchController::class, 'show'])->name('admin.photo-similarity.full');
        Route::post('/comparativas/similitud-fotos/completa', [FullPhotoSearchController::class, 'trigger'])->name('admin.photo-similarity.full.trigger');
        Route::get('/comparativas/similitud-fotos/completa/{run}/estado', [FullPhotoSearchController::class, 'status'])->name('admin.photo-similarity.full.status');
        Route::post('/comparativas/similitud-fotos/completa/vincular', [FullPhotoSearchController::class, 'link'])->name('admin.photo-similarity.full.link');
    });

    Route::get('/sistema/actividad', [SystemActivityController::class, 'index'])->name('admin.system.activity.index');

    Route::get('/sistema/failed-jobs', [FailedJobsController::class, 'index'])->name('admin.system.failed-jobs.index');
    Route::get('/sistema/failed-jobs/{id}', [FailedJobsController::class, 'show'])->name('admin.system.failed-jobs.show');
    Route::delete('/sistema/failed-jobs/{id}', [FailedJobsController::class, 'destroy'])->name('admin.system.failed-jobs.destroy');
    Route::delete('/sistema/failed-jobs', [FailedJobsController::class, 'destroyAll'])->name('admin.system.failed-jobs.destroy-all');

    Route::get('/sistema/jobs', [JobRunsController::class, 'index'])->name('admin.system.job-runs.index');
    Route::get('/sistema/jobs/historial', [JobRunsController::class, 'show'])->name('admin.system.job-runs.show');

    Route::get('/sistema/csp', [CspViolationsController::class, 'index'])->name('admin.system.csp-violations.index');

    Route::middleware('role:root')->group(function () {
        Route::get('/usuarios/{user}', [UserRolesController::class, 'show'])->name('admin.users.show');
        Route::put('/usuarios/{user}/roles', [UserRolesController::class, 'update'])->name('admin.users.roles.update');

        Route::delete('/formularios/{formSubmission}/purgar', [DeleteSubmissionController::class, 'purge'])->name('admin.submissions.purge');

        Route::get('/sistema/uploads-huerfanos', [OrphanedUploadsController::class, 'index'])->name('admin.orphaned-uploads.index');
        Route::get('/sistema/uploads-huerfanos/{eventId}', [OrphanedUploadsController::class, 'show'])->name('admin.orphaned-uploads.show');
        Route::delete('/sistema/uploads-huerfanos/{eventId}', [OrphanedUploadsController::class, 'destroy'])->name('admin.orphaned-uploads.destroy');
        Route::delete('/sistema/uploads-huerfanos', [OrphanedUploadsController::class, 'bulkDestroy'])->name('admin.orphaned-uploads.bulk-destroy');
    });

    Route::get('/mensajes', [MessagesController::class, 'index'])->name('admin.messages.index');
    Route::post('/mensajes/usuario/{user}', [MessagesController::class, 'startWithUser'])->name('admin.messages.start');
    Route::post('/mensajes/reportes/{report}/resolver', [MessagesController::class, 'resolveReport'])->name('admin.messages.reports.resolve');
    Route::get('/mensajes/{conversation}', [MessagesController::class, 'show'])->whereNumber('conversation')->name('admin.messages.show');
    Route::post('/mensajes/{conversation}', [MessagesController::class, 'reply'])->whereNumber('conversation')->name('admin.messages.reply');
    Route::post('/mensajes/{conversation}/marcar-leido', [MessagesController::class, 'markAsRead'])->whereNumber('conversation')->name('admin.messages.mark-read');
    Route::post('/mensajes/{conversation}/marcar-no-leido', [MessagesController::class, 'markAsUnread'])->whereNumber('conversation')->name('admin.messages.mark-unread');

    // Lost pets expiry reminders
    Route::get('/recordatorios-expiracion', [ExpiryRemindersController::class, 'index'])->name('admin.expiry-reminders.index');
    Route::get('/recordatorios-expiracion/{lostPet}/enviar', [ExpiryRemindersController::class, 'sendReminder'])
        ->middleware('throttle:bulk-email')
        ->name('admin.expiry-reminders.send');
    Route::post('/recordatorios-expiracion/{lostPet}/enviar', [ExpiryRemindersController::class, 'sendReminderApi'])
        ->middleware('throttle:bulk-email')
        ->name('admin.expiry-reminders.send.api');

    // Found pets expiry reminders
    Route::get('/recordatorios-encontrados', [ExpiryRemindersController::class, 'indexFoundPets'])->name('admin.expiry-reminders.found-pets');
    Route::post('/recordatorios-encontrados/{foundPet}/enviar', [ExpiryRemindersController::class, 'sendFoundPetReminder'])
        ->middleware('throttle:bulk-email')
        ->name('admin.expiry-reminders.found-pets.send.api');

    // User followup emails
    Route::get('/seguimiento-usuarios', [UserFollowupEmailsController::class, 'index'])->name('admin.user-followup.index');
    Route::post('/seguimiento-usuarios/{user}/enviar', [UserFollowupEmailsController::class, 'send'])
        ->middleware('throttle:bulk-email')
        ->name('admin.user-followup.send');
    Route::get('/sistema/seguimiento-apps', [FollowupAppClientsController::class, 'index'])
        ->middleware('can:system')
        ->name('admin.followup-app-clients.index');

    Route::get('/reporte-anual', [YearlyReportController::class, 'index'])->name('admin.yearly-report.index');
    Route::post('/reporte-anual/insights', [YearlyReportController::class, 'saveInsights'])->name('admin.yearly-report.save-insights');
    Route::get('/reporte-anual/cargar-legacy', [YearlyReportController::class, 'loadLegacy'])->name('admin.yearly-report.load-legacy');
    Route::post('/reporte-anual/generar', [YearlyReportController::class, 'generate'])->name('admin.yearly-report.generate');
    Route::get('/reporte-anual/descargar/{filename}', [YearlyReportController::class, 'download'])->name('admin.yearly-report.download');
    Route::delete('/reporte-anual/eliminar/{filename}', [YearlyReportController::class, 'delete'])->name('admin.yearly-report.delete');

    Route::get('/sistema/fondos/listar', [AdminBackgroundsController::class, 'index'])->name('admin.backgrounds.index');
    Route::get('/sistema/fondos/{background}/editar', [AdminBackgroundsController::class, 'edit'])->name('admin.backgrounds.edit');
    Route::post('/sistema/fondos/{background}/editar', [AdminBackgroundsController::class, 'update'])->name('admin.backgrounds.update');

    Route::get('/sistema/uso-ia', [AiUsageController::class, 'index'])->name('admin.ai-usage.index');

    Route::get('/sistema/tiempos-de-carga', [FormTimingStatsController::class, 'index'])->name('admin.form-timing.index');
    Route::get('/sistema/formularios', [FormFunnelStatsController::class, 'index'])->name('admin.form-funnel.index');

    Route::get('/sistema/uso-emails', [MailgunUsageController::class, 'index'])->name('admin.mailgun-usage.index');

    Route::get('/sistema/etiquetas/uso', [AdminTagStatsController::class, 'index'])->name('admin.tags.stats');

    Route::get('/sistema/mmn-por-provincia', [ProvinceSummaryController::class, 'index'])->name('admin.province-summary.index');

    Route::get('/sistema/etiquetas', [AdminTagsController::class, 'index'])->name('admin.tags.index');
    Route::get('/sistema/etiquetas/crear', [AdminTagsController::class, 'create'])->name('admin.tags.create');
    Route::post('/sistema/etiquetas', [AdminTagsController::class, 'store'])->name('admin.tags.store');
    Route::get('/sistema/etiquetas/{tag}/editar', [AdminTagsController::class, 'edit'])->name('admin.tags.edit');
    Route::put('/sistema/etiquetas/{tag}', [AdminTagsController::class, 'update'])->name('admin.tags.update');
    Route::delete('/sistema/etiquetas/{tag}', [AdminTagsController::class, 'destroy'])->name('admin.tags.destroy');

    // Journey step catalog: what each case is asked to do, and when
    Route::get('/sistema/recorrido', [AdminJourneyStepsController::class, 'index'])->name('admin.journey.index');
    Route::get('/sistema/recorrido/crear', [AdminJourneyStepsController::class, 'create'])->name('admin.journey.create');
    Route::post('/sistema/recorrido', [AdminJourneyStepsController::class, 'store'])->name('admin.journey.store');
    Route::get('/sistema/recorrido/{journeyStep}/editar', [AdminJourneyStepsController::class, 'edit'])->name('admin.journey.edit');
    Route::put('/sistema/recorrido/{journeyStep}', [AdminJourneyStepsController::class, 'update'])->name('admin.journey.update');
    Route::delete('/sistema/recorrido/{journeyStep}', [AdminJourneyStepsController::class, 'destroy'])->name('admin.journey.destroy');

    // IDM (Identificación de Mascota)
    Route::get('/sistema/idm', [AdminCredentialsController::class, 'index'])->name('admin.credentials.index');
    Route::get('/sistema/idm/{petCredential}', [AdminCredentialsController::class, 'show'])->name('admin.credentials.show');
    Route::post('/sistema/idm/{petCredential}/corregir', [AdminCredentialsController::class, 'correct'])->name('admin.credentials.correct');
    Route::post('/sistema/idm/{petCredential}/estado', [AdminCredentialsController::class, 'updateStatus'])->name('admin.credentials.status');
    Route::post('/sistema/idm/solicitud/{formSubmission}/emitir', [AdminCredentialsController::class, 'issue'])->name('admin.credentials.issue');

    Route::get('/sistema/carteles-generados', [AdminPosterImagesController::class, 'index'])->name('admin.poster-images.index');
    Route::get('/sistema/carteles-generados/{posterImage}', [AdminPosterImagesController::class, 'show'])->name('admin.poster-images.show');

    // Phone reports management
    Route::get('/reportes-telefono', [AdminPhoneReportsController::class, 'index'])->name('admin.phone-reports.index');
    Route::get('/reportes-telefono/importar', [AdminPhoneReportsController::class, 'showImportForm'])->name('admin.phone-reports.import.form');
    Route::post('/reportes-telefono/importar', [AdminPhoneReportsController::class, 'import'])->name('admin.phone-reports.import');
    Route::get('/reportes-telefono/{phoneReport}', [AdminPhoneReportsController::class, 'show'])->name('admin.phone-reports.show');
    Route::delete('/reportes-telefono/{phoneReport}', [AdminPhoneReportsController::class, 'destroy'])->name('admin.phone-reports.destroy');

    Route::prefix('/reportes')->name('reports.')->middleware(['auth', 'can:system'])->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
    });

    // Moderación de enlaces externos de los avisos
    Route::get('/enlaces', [LinkModerationController::class, 'index'])->name('admin.links.index');
    Route::post('/enlaces/{link}/aprobar', [LinkModerationController::class, 'approve'])->name('admin.links.approve');
    Route::post('/enlaces/{link}/rechazar', [LinkModerationController::class, 'reject'])->name('admin.links.reject');
    Route::post('/enlaces/{link}/reportar', [LinkModerationController::class, 'flag'])->name('admin.links.flag');
    Route::delete('/enlaces/{link}', [LinkModerationController::class, 'destroy'])->name('admin.links.destroy');

    // Directorio de grupos comunitarios (Facebook, WhatsApp, …)
    Route::get('/grupos', [SocialGroupController::class, 'index'])->name('admin.social-groups.index');
    Route::get('/grupos/crear', [SocialGroupController::class, 'create'])->name('admin.social-groups.create');
    Route::post('/grupos', [SocialGroupController::class, 'store'])->name('admin.social-groups.store');
    Route::get('/grupos/mapa', [SocialGroupController::class, 'map'])->name('admin.social-groups.map');
    Route::get('/grupos/candidatos', [SocialGroupCandidateController::class, 'index'])->name('admin.social-groups.candidates.index');
    Route::post('/grupos/candidatos/buscar', [SocialGroupCandidateController::class, 'discover'])->name('admin.social-groups.candidates.discover');
    Route::get('/grupos/candidatos/caso/{pet}', [SocialGroupCandidateController::class, 'caseScope'])->name('admin.social-groups.candidates.case-scope');
    Route::post('/grupos/candidatos/{candidate}/aprobar', [SocialGroupCandidateController::class, 'approve'])->name('admin.social-groups.candidates.approve');
    Route::post('/grupos/candidatos/{candidate}/rechazar', [SocialGroupCandidateController::class, 'reject'])->name('admin.social-groups.candidates.reject');
    Route::post('/grupos/candidatos/{candidate}/descartar', [SocialGroupCandidateController::class, 'skip'])->name('admin.social-groups.candidates.skip');
    Route::get('/grupos/{socialGroup}/editar', [SocialGroupController::class, 'edit'])->name('admin.social-groups.edit');
    Route::put('/grupos/{socialGroup}', [SocialGroupController::class, 'update'])->name('admin.social-groups.update');
    Route::delete('/grupos/{socialGroup}', [SocialGroupController::class, 'destroy'])->name('admin.social-groups.destroy');

    // Planes de difusión por caso (MMN)
    Route::get('/grupos/difusion', [OutreachPlanController::class, 'index'])->name('admin.outreach.index');
    Route::post('/grupos/difusion', [OutreachPlanController::class, 'store'])->name('admin.outreach.store');

    // Local Networks (Redes Locales)
    Route::get('/redes-locales', [LocalNetworkController::class, 'index'])->name('admin.local-networks.index');
    Route::get('/redes-locales/crear', [LocalNetworkController::class, 'create'])->name('admin.local-networks.create');
    Route::post('/redes-locales', [LocalNetworkController::class, 'store'])->name('admin.local-networks.store');
    Route::get('/redes-locales/candidatos', [LocalNetworkController::class, 'candidates'])->name('admin.local-networks.candidates');
    Route::get('/redes-locales/{localNetwork}', [LocalNetworkController::class, 'show'])->name('admin.local-networks.show');
    Route::post('/redes-locales/{localNetwork}/invitaciones', [LocalNetworkController::class, 'storeInvites'])->name('admin.local-networks.invites.store');
    Route::post('/redes-locales/desde-caso', [LocalNetworkController::class, 'storeFromCase'])->name('admin.local-networks.from-case');
    Route::post('/redes-locales/{localNetwork}/aprobar', [LocalNetworkController::class, 'approve'])->name('admin.local-networks.approve');
    Route::post('/redes-locales/{localNetwork}/cerrar', [LocalNetworkController::class, 'close'])->name('admin.local-networks.close');

    // Caminatas solidarias: who is counted in, by zone
    Route::get('/caminatas', [SearchWalksAdminController::class, 'index'])->name('admin.search-walks.index');
    Route::get('/caminatas/exportar', [SearchWalksAdminController::class, 'export'])->name('admin.search-walks.export');
});

Route::get('/publicaciones/perdidos/caninos', [SubmissionsController::class, 'index'])->name('submissions.index');

Route::get('/publicacion/completado/{token}', SubmissionCompleteController::class)->name('submissions.complete');
Route::get('/app/casos/{submission}/publicar', AppCaseLinkController::class)->middleware(['signed', 'throttle:10,1'])->name('mobile-app.cases.verify');
Route::put('/publicacion/{token}/telefono', [QuickPostPhoneController::class, 'update'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('quick-post.phone.update');

// Quick lost/found post: one page, open to guests, published once the account
// exists. Same form submission as the wizard; staff can try it while it is off.
Route::middleware(EnsureQuickPostAvailable::class)->group(function () {
    foreach (['lost' => 'perdidos', 'found' => 'encontrados'] as $kind => $segment) {
        Route::get("/{$segment}/publicar", [QuickPostController::class, 'choose'])
            ->defaults('kind', $kind)
            ->name("quick-post.{$kind}");
        Route::get("/{$segment}/publicar/continuar", [QuickPostController::class, 'resume'])
            ->defaults('kind', $kind)
            ->middleware('auth')
            ->name("quick-post.{$kind}.resume");
        Route::get("/{$segment}/publicar/{species}/formulario-completo", [QuickPostController::class, 'wizard'])
            ->defaults('kind', $kind)
            ->whereIn('species', array_keys(QuickPostController::SPECIES))
            ->name("quick-post.{$kind}.wizard");
        Route::get("/{$segment}/publicar/{species}", [QuickPostController::class, 'create'])
            ->defaults('kind', $kind)
            ->whereIn('species', array_keys(QuickPostController::SPECIES))
            ->name("quick-post.{$kind}.create");
        Route::post("/{$segment}/publicar/{species}", [QuickPostController::class, 'store'])
            ->defaults('kind', $kind)
            ->whereIn('species', array_keys(QuickPostController::SPECIES))
            ->middleware('throttle:10,1')
            ->name("quick-post.{$kind}.store");
    }

    Route::post('/publicar/fotos/{eventId}', [FormPhotoUploadController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('quick-post.photos.store');
    Route::delete('/publicar/fotos/{eventId}/{name}', [FormPhotoUploadController::class, 'destroy'])
        ->middleware('throttle:60,1')
        ->name('quick-post.photos.destroy');
});

// Browse pets with filter + sort
Route::get('/explorar', [BrowsePetsController::class, 'index'])->name('browse-pets.index')->middleware('throttle:3,1');

// Pinterest-style masonry exploration: mixed lost/found/seen feed
Route::get('/explorar/mosaico', [BrowsePetsController::class, 'masonry'])->name('browse-pets.masonry');
Route::get('/api/explorar/mosaico', [BrowsePetsController::class, 'masonryFetch'])->name('browse-pets.masonry.fetch');

// Unified pet search interface
Route::get('/buscar', [SearchPetsController::class, 'index'])->name('search-pets.index');
Route::match(['GET', 'POST'], '/api/buscar', [SearchPetsController::class, 'searchAjax'])->name('search-pets.search-ajax');

// Backwards compatibility redirects
Route::redirect('/buscar/mascotas', '/buscar', 301);
Route::redirect('/buscar/mascotas/avanzado', '/buscar', 301);
Route::redirect('/buscar/mascotas/resultados', '/buscar', 301);

// The wizards' first page sits outside the group below so the quick post
// redirect runs before the login wall: with the quick form on, a guest
// lands on it instead of on the login screen.
Route::get('/perdidos/caninos', [LostDogsController::class, 'create'])
    ->middleware([RedirectToQuickPost::class.':lost,perro', 'auth', 'verified'])
    ->name('lost-dogs.create');
Route::get('/perdidos/felinos', [LostCatsController::class, 'create'])
    ->middleware([RedirectToQuickPost::class.':lost,gato', 'auth', 'verified'])
    ->name('lost-cats.create');
Route::get('/encontrados/caninos', [FoundDogsController::class, 'create'])
    ->middleware([RedirectToQuickPost::class.':found,perro', 'auth', 'verified'])
    ->name('found-dogs.create');
Route::get('/encontrados/felinos', [FoundCatsController::class, 'create'])
    ->middleware([RedirectToQuickPost::class.':found,gato', 'auth', 'verified'])
    ->name('found-cats.create');

// Publishing a pet case requires a verified account: the family behind a post
// has to be reachable, and an account is the only handle we keep on them.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/perdidos/caninos', [LostDogsController::class, 'store'])->name('lost-dogs.store');

    Route::post('/formularios/embudo', [FormFunnelController::class, 'store'])
        ->middleware('throttle:120,1')
        ->name('form-funnel.store');

    Route::post('/form-photos/{eventId}', [FormPhotoUploadController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('form-photos.store');
    Route::delete('/form-photos/{eventId}/{name}', [FormPhotoUploadController::class, 'destroy'])
        ->middleware('throttle:60,1')
        ->name('form-photos.destroy');

    Route::get('/avistados/caninos', [SeenDogsController::class, 'create'])->name('seen-dogs.create');
    Route::post('/avistados/caninos', [SeenDogsController::class, 'store'])->name('seen-dogs.store');

    Route::get('/avistados/animales', [SeenPetsController::class, 'create'])->name('seen-pets.create');
    Route::post('/avistados/animales', [SeenPetsController::class, 'store'])->name('seen-pets.store');

    Route::post('/encontrados/caninos', [FoundDogsController::class, 'store'])->name('found-dogs.store');

    Route::post('/perdidos/felinos', [LostCatsController::class, 'store'])->name('lost-cats.store');

    Route::get('/avistados/felinos', [SeenCatsController::class, 'create'])->name('seen-cats.create');
    Route::post('/avistados/felinos', [SeenCatsController::class, 'store'])->name('seen-cats.store');

    Route::post('/encontrados/felinos', [FoundCatsController::class, 'store'])->name('found-cats.store');
});

// Buscar por foto (beta): guests reach the form, a verified account runs the search.
Route::get('/buscar-por-foto', [PhotoLookupController::class, 'create'])->name('photo-lookup.create');
Route::post('/buscar-por-foto/borrador', [PhotoLookupController::class, 'draft'])->middleware('throttle:20,1')->name('photo-lookup.draft');
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/buscar-por-foto', [PhotoLookupController::class, 'store'])->middleware('throttle:10,1')->name('photo-lookup.store');
    Route::get('/buscar-por-foto/{photoLookup}', [PhotoLookupController::class, 'show'])->name('photo-lookup.show');
    Route::get('/buscar-por-foto/{photoLookup}/estado', [PhotoLookupController::class, 'status'])->name('photo-lookup.status');
    Route::get('/buscar-por-foto/{photoLookup}/foto/{index}', [PhotoLookupController::class, 'image'])->whereNumber('index')->name('photo-lookup.image');
    Route::get('/buscar-por-foto/{photoLookup}/reportar/{kind}', [PhotoLookupController::class, 'handoff'])->whereIn('kind', ['perdido', 'encontrado'])->name('photo-lookup.handoff');
});

// Browser extension: an account approves it here and gets a photo-search token.
Route::middleware('auth')->group(function () {
    Route::get('/extension/conectar', [ExtensionConnectController::class, 'show'])->name('extension.connect');
    Route::post('/extension/conectar', [ExtensionConnectController::class, 'store'])->middleware('throttle:10,1')->name('extension.connect.store');
    Route::delete('/extension/conexiones/{token}', [ExtensionConnectController::class, 'destroy'])->whereNumber('token')->name('extension.connect.destroy');
});

// Búsqueda rápida (beta): natural-language search. Guests type and log in; a verified account searches.
Route::get('/buscar/rapida', [QuickSearchController::class, 'create'])->name('quick-search.create');
Route::post('/buscar/rapida/borrador', [QuickSearchController::class, 'draft'])->middleware('throttle:20,1')->name('quick-search.draft');
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/buscar/rapida', [QuickSearchController::class, 'store'])->middleware('throttle:10,1')->name('quick-search.store');
    Route::get('/buscar/rapida/{quickSearch}', [QuickSearchController::class, 'show'])->whereNumber('quickSearch')->name('quick-search.show');
    Route::post('/buscar/rapida/{quickSearch}/valoracion', [QuickSearchController::class, 'rate'])->whereNumber('quickSearch')->middleware('throttle:60,1')->name('quick-search.rate');
});

// Quick Sighting - Modern short URL
Route::get('/avistaje', [QuickSightingController::class, 'create'])->name('quick-sighting.create');
Route::post('/avistaje', [QuickSightingController::class, 'store'])->name('quick-sighting.store')->middleware('throttle:quick-sighting');
Route::get('/avistaje/{token}/status', [QuickSightingFollowupController::class, 'status'])->name('quick-sighting.followup.status');
Route::get('/avistaje/{token}/buscar', QuickSightingClaimController::class)->name('quick-sighting.claim');
Route::post('/avistaje/{token}/parecidos/{petSightseeing}', [SighterVerdictController::class, 'store'])->middleware(['auth', 'throttle:30,1'])->name('quick-sighting.verdict');

// Quick Sightseeings - Public browse
Route::get('/avistajes', [QuickSightseeingBrowseController::class, 'index'])->name('quick-sightseeings.index');
Route::get('/avistajes/{quickSightseeing}', [QuickSightseeingBrowseController::class, 'show'])->name('quick-sightseeings.show');

Route::get('/reunidos/caninos', [ReunitedDogsController::class, 'create'])->name('reunited-dogs.create');
Route::post('/reunidos/caninos', [ReunitedDogsController::class, 'store'])->name('reunited-dogs.store');

Route::get('/reunidos/felinos', [ReunitedCatsController::class, 'create'])->name('reunited-cats.create');
Route::post('/reunidos/felinos', [ReunitedCatsController::class, 'store'])->name('reunited-cats.store');

// El formulario de IDM es uno solo: la especie viaja en la url, para que perros y
// gatos compartan asistente, validación y procesador.
Route::get('/credencial', [CredentialLandingController::class, 'index'])->name('credential.landing');

Route::get('/credencial/felinos', [CredentialController::class, 'create'])->defaults('species', 'felinos')->name('credential-cats.create');
Route::post('/credencial/felinos', [CredentialController::class, 'store'])->defaults('species', 'felinos')->middleware(['auth', 'verified'])->name('credential-cats.store');

Route::get('/credencial/caninos', [CredentialController::class, 'create'])->defaults('species', 'caninos')->name('credential-dogs.create');
Route::post('/credencial/caninos', [CredentialController::class, 'store'])->defaults('species', 'caninos')->middleware(['auth', 'verified'])->name('credential-dogs.store');

// El nombre viejo de la pantalla, para los enlaces que ya andan dando vueltas.
Route::permanentRedirect('/mis-idm', '/mis-mascotas');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/mis-mascotas', [MyCredentialsController::class, 'index'])->name('pets.mine');

    Route::get('/idm/{petCredential}/renovar', [CredentialRenewalController::class, 'show'])->name('credential.renew.show');
    Route::post('/idm/{petCredential}/renovar', [CredentialRenewalController::class, 'store'])->name('credential.renew.store');

    Route::get('/idm/{petCredential}/editar', [CredentialReissueController::class, 'edit'])->name('credential.edit');
    Route::put('/idm/{petCredential}/editar', [CredentialReissueController::class, 'update'])->name('credential.update');

    Route::put('/idm/{petCredential}/visibilidad', [CredentialSettingsController::class, 'update'])->name('credential.settings.update');

    // Un clic desde el documento al aviso de extravío, con todo ya cargado.
    Route::get('/idm/{petCredential}/publicar-perdido', [CredentialLostReportController::class, 'create'])->name('credential.report-lost');
});

// Invitación posterior a un reencuentro: enlace firmado y personal.
Route::get('/idm/invitacion/{pet}', [CredentialInviteController::class, 'accept'])
    ->middleware('signed')
    ->name('credential.invite');

Route::get('/similares/perdido/{lostPet}', [SimilarFoundMapsController::class, 'index'])->name('similar-found.index');
Route::get('/similares/encontrado/{foundPet}', [SimilarLostMapsController::class, 'index'])->name('similar-lost.index');

Route::get('/testimonios', [TestimonialController::class, 'index'])->name('testimonials.index');
Route::get('/testimonios/crear', [TestimonialController::class, 'create'])->name('testimonials.create');
Route::post('/testimonios', [TestimonialController::class, 'store'])->name('testimonials.store');
Route::get('/testimonio/{testimonial}/gracias', [TestimonialController::class, 'success'])->name('testimonials.success');
Route::get('/testimonio/{testimonial}', [TestimonialController::class, 'show'])->name('testimonials.show');

// Local Networks (Red Local) - public directory
Route::get('/redes-locales', [PublicLocalNetworkController::class, 'index'])->name('local-network.index');

// Newsletter double opt-in and one-click unsubscribe. Public on purpose: both
// links are opened straight from an inbox, often in a signed-out browser.
Route::get('/boletines/confirmar/{subscription}', [NewsletterPreferencesController::class, 'confirm'])
    ->middleware('signed')
    ->name('newsletter.confirm');
Route::get('/boletines/baja/{subscription}', [NewsletterPreferencesController::class, 'unsubscribe'])
    ->middleware('signed')
    ->name('newsletter.unsubscribe');

// Local Network invitations (Red Local) - consent page is public, joining requires auth
Route::get('/redes-locales/invitacion/{token}', [LocalNetworkInviteController::class, 'show'])->middleware('signed')->name('local-network.invite.show');
Route::post('/redes-locales/invitacion/{token}/rechazar', [LocalNetworkInviteController::class, 'decline'])->name('local-network.invite.decline');
Route::get('/redes-locales/invitacion/{token}/no-invitar', [LocalNetworkInviteController::class, 'optOut'])->middleware('signed')->name('local-network.invite.opt-out');
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/redes-locales/invitacion/{token}/aceptar', [LocalNetworkInviteController::class, 'accept'])->name('local-network.invite.accept');
});

// Local Network open join link (shared on WhatsApp) and mission check-ins
Route::get('/redes-locales/{localNetwork}/unirme', [JoinLocalNetworkController::class, 'show'])->whereNumber('localNetwork')->name('local-network.join.show');
Route::post('/redes-locales/{localNetwork}/unirme', [JoinLocalNetworkController::class, 'store'])->whereNumber('localNetwork')->middleware('throttle:6,1')->name('local-network.join.store');
Route::post('/redes-locales/{localNetwork}/salir', [JoinLocalNetworkController::class, 'leave'])->whereNumber('localNetwork')->middleware('auth')->name('local-network.leave');
Route::post('/redes-locales/misiones/{mission}/hecho', [LocalNetworkMissionController::class, 'checkin'])->name('local-network.missions.checkin');

// Local Network public detail page (registered after the specific invitacion routes)
Route::get('/redes-locales/{localNetwork}', [PublicLocalNetworkController::class, 'show'])->name('local-network.show');

// Phone Reports - Report malicious phone numbers (auth required)
Route::get('/reportar-telefono', [PhoneReportController::class, 'create'])->name('phone-reports.create');
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/reportar-telefono', [PhoneReportController::class, 'store'])->name('phone-reports.store');
    Route::get('/reportar-telefono/gracias', [PhoneReportController::class, 'success'])->name('phone-reports.success');
});

Route::get('/widgets/cercanas/perdidas', [NearbyPetsController::class, 'index'])->name('widgets.nearby.index');
Route::get('/widgets/cercanas/encontradas', [FoundPetsController::class, 'index'])->name('widgets.found.index');
Route::get('/widgets/festivo/perdidas', [FestivePetsController::class, 'index'])->name('widgets.festive.index');
Route::get('/widgets/cercanas/reencontradas', [ReunitedPetsController::class, 'index'])->name('widgets.reunited.index');
Route::get('/widgets/marquee/mascotas', [PetMarqueeController::class, 'index'])->name('widgets.marquee.index');

Route::get('/ads/click/{ad}', [ClickController::class, 'track'])->name('ads.click');

Route::get('/sobre-nosotros', [AboutController::class, 'index'])->name('about');
Route::get('/prensa', [PressController::class, 'index'])->name('press');

// Charlas: encuentros de capacitación para rescatistas, tránsitos y voluntarios.
Route::get('/charlas', [MeetupsController::class, 'index'])->name('meetups.index');
Route::get('/charlas/{meetup}/registrarme', [MeetupsController::class, 'signup'])->name('meetups.signup');
Route::middleware('auth')->group(function () {
    Route::get('/charlas/{meetup}/ingresar', [MeetupsController::class, 'login'])->name('meetups.login');
    Route::get('/charlas/{meetup}/calendario.ics', [MeetupsController::class, 'calendar'])->name('meetups.calendar');
});
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/charlas/{meetup}/asistencia', [MeetupsController::class, 'attend'])->name('meetups.attend');
    Route::delete('/charlas/{meetup}/asistencia', [MeetupsController::class, 'withdraw'])->name('meetups.withdraw');
});
Route::get('/charlas/{meetup}', [MeetupsController::class, 'show'])->name('meetups.show');

Route::get('/como-funciona', [HowItWorksController::class, 'index'])->name('how-it-works');

// Public yearly report
Route::get('/reporte-anual/{year}', [YearlyReportController::class, 'show'])->name('yearly-report.public');

require __DIR__.'/auth.php';
