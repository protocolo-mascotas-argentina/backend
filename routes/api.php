<?php

use App\Http\Controllers\API\ApifyInstagramWebhookController;
use App\Http\Controllers\API\CspReportController;
use App\Http\Controllers\API\EbookProgressController;
use App\Http\Controllers\API\LostPetWebhookController;
use App\Http\Controllers\API\MailerLiteWebhookController;
use App\Http\Controllers\API\MailgunWebhookController;
use App\Http\Controllers\API\Map\PetMapController;
use App\Http\Controllers\API\Map\PetMatchMapController;
use App\Http\Controllers\API\PetComparisonApiController;
use App\Http\Controllers\API\V1\AppCaseController;
use App\Http\Controllers\API\V1\AppModerationController;
use App\Http\Controllers\API\V1\AppRelayController;
use App\Http\Controllers\API\V1\AppSightingController;
use App\Http\Controllers\API\V1\AppSpreadController;
use App\Http\Controllers\API\V1\AppStaffController;
use App\Http\Controllers\API\V1\AppStaffReviewController;
use App\Http\Controllers\API\V1\AppStatsController;
use App\Http\Controllers\API\V1\AppTrustController;
use App\Http\Controllers\API\V1\ExtensionPhotoLookupController;
use App\Http\Controllers\API\V1\ExtensionPostAnalysisController;
use App\Http\Controllers\API\V1\ExtensionSocialLeadController;
use App\Http\Controllers\API\V1\PublicPetController;
use App\Http\Middleware\RecordAiApiUsage;
use App\Services\PhotoLookup\ExtensionTokens;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public v1 API (open, unauthenticated, for external AI & integrations)
|--------------------------------------------------------------------------
|
| Read-only. Only exposes public posts (ACTIVE + REUNITED, privacy level 1)
| with contact masked and coordinates fuzzed. Spec: public/api/v1/openapi.json.
|
*/
Route::prefix('v1')->name('api.v1.')->middleware(['throttle:30,1', 'cache.headers:public;max_age=120;etag', RecordAiApiUsage::class])->group(function () {
    Route::get('/pets', [PublicPetController::class, 'index'])->name('pets.index');
    Route::match(['get', 'post'], '/pets/match', [PublicPetController::class, 'match'])->name('pets.match');
    Route::get('/pets/{pet}', [PublicPetController::class, 'show'])->name('pets.show');
    Route::get('/meta', [PublicPetController::class, 'meta'])->name('meta');
});

/*
| Phone app (mm-mobile): a family sends a lost or found case, confirms its
| e-mail with a code, and may close the post later from the same phone.
| Nothing is public until the code is confirmed. Switch: MobileAppSettings.
*/
Route::prefix('v1/app-cases')->name('api.v1.app-cases.')->middleware('throttle:mobile-app-cases')->group(function () {
    Route::get('/config', [AppCaseController::class, 'config'])->name('config');
    Route::post('/', [AppCaseController::class, 'store'])->name('store');
    Route::get('/{token}', [AppCaseController::class, 'show'])->name('show');
    Route::post('/{token}/verify', [AppCaseController::class, 'verify'])->name('verify');
    Route::post('/{token}/resend', [AppCaseController::class, 'resend'])->name('resend');
    Route::post('/{token}/heartbeat', [AppCaseController::class, 'heartbeat'])->name('heartbeat');
    Route::post('/{token}/close', [AppCaseController::class, 'close'])->name('close');
});

/*
| Phone app knocks, carried for phones that never meet. Opaque to the site:
| each knock is signed by its sender and sealed to its recipient. Optional on
| both ends. Switch: MobileAppSettings::relayKnocks.
*/
Route::prefix('v1/app-relay')->name('api.v1.app-relay.')->middleware('throttle:mobile-app-relay')->group(function () {
    Route::post('/knocks', [AppRelayController::class, 'store'])->name('knocks.store');
    Route::post('/knocks/pull', [AppRelayController::class, 'pull'])->name('knocks.pull');
});

/*
| Phone app seen cases, kept as quick sightings for staff to review. Signed
| by the phone key; no account. Switch: MobileAppSettings::acceptSightings.
*/
Route::post('v1/app-sightings', [AppSightingController::class, 'store'])->middleware('throttle:mobile-app-sightings')->name('api.v1.app-sightings.store');
Route::post('v1/app-sightings/status', [AppSightingController::class, 'status'])->middleware('throttle:mobile-app-trust')->name('api.v1.app-sightings.status');

/*
| Phone app moderation: a phone reports a case it received for staff to
| review; removals (signed tombstones) are served to every phone. Reports
| switch: MobileAppSettings::acceptReports. Removals are always served.
*/
Route::prefix('v1/app-moderation')->name('api.v1.app-moderation.')->middleware('throttle:mobile-app-moderation')->group(function () {
    Route::post('/reports', [AppModerationController::class, 'store'])->name('reports.store');
    Route::get('/tombstones', [AppModerationController::class, 'tombstones'])->name('tombstones');
});

/*
| Phone app trust: a phone fetches the site's signed attestation about its own
| key (verified and reunited posts), with a request signed by that key.
*/
Route::post('v1/app-trust/attestation', [AppTrustController::class, 'attestation'])->middleware('throttle:mobile-app-trust')->name('api.v1.app-trust.attestation');

/*
| Phone app spread: carry receipts (a case with a post here passed hand to
| hand) and meeting receipts, each signed by the phones; they light network
| velitas. Switch: MobileAppSettings::acceptCarries.
*/
Route::post('v1/app-spread/carries', [AppSpreadController::class, 'store'])->middleware('throttle:mobile-app-spread')->name('api.v1.app-spread.carries.store');
Route::post('v1/app-stats/reports', [AppStatsController::class, 'store'])->middleware('throttle:mobile-app-stats')->name('api.v1.app-stats.reports.store');
Route::post('v1/app-stats/reach', [AppStatsController::class, 'reach'])->middleware('throttle:mobile-app-stats-reach')->name('api.v1.app-stats.reach');
Route::post('v1/app-spread/status', [AppSpreadController::class, 'status'])->middleware('throttle:mobile-app-spread')->name('api.v1.app-spread.status');

/*
| Phone app staff link: a staff account links a key its phone made for staff
| tools alone, with a code from Mi cuenta. Every request is signed with that
| key and checked against the account's permissions. Switch: MobileAppSettings::accountLink.
*/
Route::prefix('v1/app-staff')->name('api.v1.app-staff.')->middleware('throttle:mobile-app-staff')->group(function () {
    Route::post('/link', [AppStaffController::class, 'link'])->name('link');
    Route::post('/me', [AppStaffController::class, 'me'])->name('me');
    Route::post('/unlink', [AppStaffController::class, 'unlink'])->name('unlink');
    Route::post('/sightings/queue', [AppStaffReviewController::class, 'queue'])->name('sightings.queue');
    Route::post('/sightings/review', [AppStaffReviewController::class, 'act'])->name('sightings.review');
});

/*
| Browser extension: photo search for the account that approved the token at
| /extension/conectar. Same credits and monthly allowance as the web form.
*/
Route::prefix('v1')->name('api.extension.')->middleware(['auth:sanctum', 'abilities:'.ExtensionTokens::ABILITY, 'throttle:30,1'])->group(function () {
    Route::get('/extension/account', [ExtensionPhotoLookupController::class, 'account'])->name('account');
    Route::delete('/extension/token', [ExtensionPhotoLookupController::class, 'disconnect'])->name('disconnect');
    Route::post('/photo-lookups', [ExtensionPhotoLookupController::class, 'store'])->middleware('throttle:10,1')->name('photo-lookups.store');
    Route::get('/photo-lookups/{photoLookup}', [ExtensionPhotoLookupController::class, 'show'])->name('photo-lookups.show');
    Route::post('/post-analyses', [ExtensionPostAnalysisController::class, 'store'])->middleware('throttle:10,1')->name('post-analyses.store');
    Route::post('/social-leads', [ExtensionSocialLeadController::class, 'store'])->name('social-leads.store');
});

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/extraviados', [LostPetWebhookController::class, 'create']);

Route::get('/pets/{pet}/comparisons', [PetComparisonApiController::class, 'index'])->name('api.pets.comparisons');

Route::middleware('throttle:30,1')->group(function () {
    Route::get('/pets', [PetMapController::class, 'index']);
    Route::get('/pet-matches', [PetMatchMapController::class, 'index']);
});

Route::post('/csp-report', CspReportController::class)->name('api.csp-report');

Route::post('/mail/permanent-failure', [MailgunWebhookController::class, 'permanentFailure'])->name('api.mail.permanent-failure');

Route::post('/webhooks/apify/instagram', ApifyInstagramWebhookController::class)->name('api.webhooks.apify.instagram');

// Own throttle: MailerLite delivers from a small pool of IPs, so the shared
// 60/min `api` bucket would drop events during a bounce storm and MailerLite
// only retries three times before giving up. The group limiter has to be
// dropped explicitly — stacked limiters both apply and the stricter one wins.
Route::post('/webhooks/mailerlite', MailerLiteWebhookController::class)
    ->withoutMiddleware(ThrottleRequests::class.':api')
    ->middleware('throttle:300,1')
    ->name('api.webhooks.mailerlite');

// Ebook progress tracking (authenticated)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/ebooks/{ebook}/progress', [EbookProgressController::class, 'get'])->name('api.ebooks.progress.get');
    Route::post('/ebooks/{ebook}/progress', [EbookProgressController::class, 'update'])->name('api.ebooks.progress.update');
    Route::post('/ebooks/{ebook}/complete', [EbookProgressController::class, 'markComplete'])->name('api.ebooks.progress.complete');
});
