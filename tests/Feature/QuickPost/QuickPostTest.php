<?php

namespace Tests\Feature\QuickPost;

use App\Enums\BannedIdentifierType;
use App\Enums\FormFunnelStage;
use App\Enums\FormFunnelVariant;
use App\Http\Controllers\QuickPostController;
use App\Http\Middleware\EnsureQuickPostAvailable;
use App\Http\Middleware\RedirectToQuickPost;
use App\Jobs\ProcessFormSubmissionJob;
use App\Listeners\ClaimQuickPostDraft;
use App\Listeners\ResumeQuickPostOnVerification;
use App\Models\FormFunnelEvent;
use App\Models\FormSubmission;
use App\Models\PostDraft;
use App\Models\User;
use App\Rules\NotBannedEmail;
use App\Services\Bans\BanList;
use App\Services\QuickPost\QuickPostAccount;
use App\Services\QuickPost\QuickPostDrafts;
use App\Services\QuickPost\QuickPostPublisher;
use App\Settings\QuickPostSettings;
use App\Utils\Enums\FormType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\MocksRecaptcha;
use Tests\TestCase;

#[CoversClass(QuickPostController::class)]
#[CoversClass(QuickPostDrafts::class)]
#[CoversClass(QuickPostAccount::class)]
#[CoversClass(QuickPostPublisher::class)]
#[CoversClass(EnsureQuickPostAvailable::class)]
#[CoversClass(RedirectToQuickPost::class)]
#[CoversClass(ClaimQuickPostDraft::class)]
#[CoversClass(ResumeQuickPostOnVerification::class)]
class QuickPostTest extends TestCase
{
    use MocksRecaptcha;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Queue::fake();
        QuickPostSettings::fake(['enabled' => true, 'dailyLimit' => 3, 'publishBeforeVerify' => true]);
        config(['biz.pet_attributes.ai_enabled' => false, 'recaptcha.enabled' => false]);
    }

    public function test_while_off_the_form_does_not_exist_for_the_public(): void
    {
        QuickPostSettings::fake(['enabled' => false, 'dailyLimit' => 3, 'publishBeforeVerify' => true]);

        $this->get(route('quick-post.lost'))->assertNotFound();
        $this->get(route('quick-post.found.create', ['species' => 'gato']))->assertNotFound();
        $this->post(route('quick-post.lost.store', ['species' => 'perro']))->assertNotFound();
    }

    public function test_while_off_staff_can_try_it(): void
    {
        QuickPostSettings::fake(['enabled' => false, 'dailyLimit' => 3, 'publishBeforeVerify' => true]);

        $this->actingAs($this->operator())
            ->get(route('quick-post.lost.create', ['species' => 'perro']))
            ->assertOk();
    }

    public function test_a_guest_picks_the_species_with_one_tap(): void
    {
        $this->get(route('quick-post.found'))
            ->assertOk()
            ->assertSee(route('quick-post.found.create', ['species' => 'perro']))
            ->assertSee(route('quick-post.found.create', ['species' => 'gato']));
    }

    public function test_a_guest_opens_the_form_and_gets_a_draft(): void
    {
        $response = $this->get(route('quick-post.lost.create', ['species' => 'gato']));

        $response->assertOk()->assertSee('Publicá a tu gato perdido')->assertSee('data-date-preview', false)->assertSee('x-text="longLabel"', false);

        $draft = PostDraft::query()->sole();
        $this->assertSame(FormType::LOST_CAT, $draft->form_type);
        $this->assertNull($draft->user_id);
        $response->assertCookie(QuickPostDrafts::COOKIE, $draft->event_id);

        $opened = FormFunnelEvent::query()->where('event_id', $draft->event_id)->sole();
        $this->assertSame(FormFunnelVariant::Quick, $opened->variant);
        $this->assertSame(FormFunnelStage::Opened, $opened->stage);
    }

    public function test_coming_back_reopens_the_same_draft(): void
    {
        $draft = PostDraft::factory()->ofType(FormType::LOST_DOG)->filled(['pet_name' => 'Firulais'])->create();

        $this->withCookie(QuickPostDrafts::COOKIE, $draft->event_id)
            ->get(route('quick-post.lost.create', ['species' => 'perro']))
            ->assertOk()
            ->assertSee('value="Firulais"', false);

        $this->assertSame(1, PostDraft::query()->count());
    }

    public function test_someone_elses_draft_is_never_reopened(): void
    {
        $draft = PostDraft::factory()->ofType(FormType::LOST_DOG)->ownedBy(User::factory()->create())->filled()->create();

        $this->actingAs(User::factory()->create())
            ->withCookie(QuickPostDrafts::COOKIE, $draft->event_id)
            ->get(route('quick-post.lost.create', ['species' => 'perro']))
            ->assertOk();

        $this->assertSame(2, PostDraft::query()->count());
    }

    public function test_a_guest_can_stage_photos_for_their_draft(): void
    {
        $this->get(route('quick-post.lost.create', ['species' => 'perro']));
        $draft = PostDraft::query()->sole();

        $this->post(route('quick-post.photos.store', ['eventId' => $draft->event_id]), [
            'photo' => UploadedFile::fake()->image('toby.jpg', 800, 600),
        ])->assertOk()->assertJsonStructure(['name', 'url']);

        $this->assertCount(1, Storage::disk('public')->files('uploads/'.$draft->event_id));
    }

    public function test_a_guest_creates_the_account_on_the_form_and_publishes_at_once(): void
    {
        $this->get(route('quick-post.lost.create', ['species' => 'perro']));
        $draft = PostDraft::query()->sole();

        $this->withCookie(QuickPostDrafts::COOKIE, $draft->event_id)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, $this->newAccount()))
            ->assertRedirect(route('submissions.complete', ['token' => $draft->event_id]));

        $user = User::query()->where('email', 'ana@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Ana Gómez', $user->name);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertSame('203.0.113.7', $user->terms_accepted_ip);
        $this->assertSame('2214567890', $user->phone);

        $submission = FormSubmission::query()->sole();
        $this->assertSame($user->id, $submission->user_id);
        $this->assertSame($user->id, $draft->refresh()->user_id);
        $this->assertArrayNotHasKey('account_password', $draft->payload);
        $this->assertArrayNotHasKey('account_email', $submission->getPayload());
        Queue::assertPushed(ProcessFormSubmissionJob::class);

        foreach ([FormFunnelStage::Registered, FormFunnelStage::Claimed, FormFunnelStage::Submitted] as $stage) {
            $this->assertTrue(FormFunnelEvent::query()->where('event_id', $draft->event_id)->where('stage', $stage)->exists(), $stage->value);
        }
    }

    public function test_a_guest_with_an_account_logs_in_on_the_form_and_publishes(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        $this->get(route('quick-post.found.create', ['species' => 'gato']));
        $draft = PostDraft::query()->sole();

        $this->withCookie(QuickPostDrafts::COOKIE, $draft->event_id)
            ->post(route('quick-post.found.store', ['species' => 'gato']), $this->payload($draft, [
                'account_email' => 'ANA@example.com ',
                'account_password' => 'password',
            ]))
            ->assertRedirect(route('submissions.complete', ['token' => $draft->event_id]));

        $this->assertAuthenticatedAs($user);
        $this->assertSame($user->id, FormSubmission::query()->sole()->user_id);
        $this->assertSame(1, User::query()->count());
    }

    public function test_a_wrong_password_keeps_the_draft_and_publishes_nothing(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);
        $this->get(route('quick-post.lost.create', ['species' => 'perro']));
        $draft = PostDraft::query()->sole();

        $this->withCredentials()
            ->withCookie(QuickPostDrafts::COOKIE, $draft->event_id)
            ->postJson(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, [
                'account_email' => 'ana@example.com',
                'account_password' => 'not-the-password',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['account_password' => 'Ese e-mail ya tiene cuenta y la contraseña no coincide.']);

        $this->assertGuest();
        $this->assertSame('Toby', $draft->refresh()->payload['pet_name']);
        $this->assertSame(0, FormSubmission::query()->count());
    }

    public function test_a_banned_account_cannot_log_in_from_the_form(): void
    {
        User::factory()->create(['email' => 'ana@example.com', 'banned_at' => now()]);
        $this->get(route('quick-post.lost.create', ['species' => 'perro']));
        $draft = PostDraft::query()->sole();

        $this->withCookie(QuickPostDrafts::COOKIE, $draft->event_id)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, [
                'account_email' => 'ana@example.com',
                'account_password' => 'password',
            ]))
            ->assertSessionHasErrors('account_password');

        $this->assertGuest();
        $this->assertSame(0, FormSubmission::query()->count());
    }

    public function test_a_banned_email_cannot_sign_up_from_the_form(): void
    {
        app(BanList::class)->add(BannedIdentifierType::Email, 'ana@example.com', 'prueba');
        $this->get(route('quick-post.lost.create', ['species' => 'perro']));
        $draft = PostDraft::query()->sole();

        $this->withCookie(QuickPostDrafts::COOKIE, $draft->event_id)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, $this->newAccount()))
            ->assertSessionHasErrors(['account_email' => NotBannedEmail::MESSAGE]);

        $this->assertSame(0, User::query()->count());
    }

    public function test_a_guest_has_to_say_who_they_are(): void
    {
        $this->get(route('quick-post.lost.create', ['species' => 'perro']));
        $draft = PostDraft::query()->sole();

        $this->withCredentials()
            ->withCookie(QuickPostDrafts::COOKIE, $draft->event_id)
            ->postJson(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['account_email', 'account_password']);

        $this->withCredentials()
            ->withCookie(QuickPostDrafts::COOKIE, $draft->event_id)
            ->postJson(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, [...$this->newAccount(), 'account_name' => '', 'account_password' => 'corta']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['account_name', 'account_password']);

        $this->assertSame(0, User::query()->count());
    }

    public function test_a_new_account_needs_the_captcha_when_it_is_on(): void
    {
        config(['recaptcha.enabled' => true]);
        $this->fakeRecaptcha();
        $this->get(route('quick-post.lost.create', ['species' => 'perro']))->assertViewHas('recaptcha', true);
        $draft = PostDraft::query()->sole();

        $this->withCookie(QuickPostDrafts::COOKIE, $draft->event_id)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, $this->newAccount()))
            ->assertSessionHasErrors('g-recaptcha-response');

        $this->withCookie(QuickPostDrafts::COOKIE, $draft->event_id)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, [...$this->newAccount(), 'g-recaptcha-response' => 'token']))
            ->assertRedirect(route('submissions.complete', ['token' => $draft->event_id]));
    }

    public function test_publishing_with_google_keeps_the_draft_and_comes_back_to_publish(): void
    {
        $this->get(route('quick-post.lost.create', ['species' => 'perro']));
        $draft = PostDraft::query()->sole();

        $this->withCredentials()
            ->withCookie(QuickPostDrafts::COOKIE, $draft->event_id)
            ->postJson(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, ['account' => 'google']))
            ->assertOk()
            ->assertExactJson(['redirect' => route('auth.google')]);

        $this->assertSame('Toby', $draft->refresh()->payload['pet_name']);
        $this->assertSame(route('quick-post.lost.resume'), session('url.intended'));
        $this->assertTrue(FormFunnelEvent::query()->where('event_id', $draft->event_id)->where('stage', FormFunnelStage::SentToAuth)->exists());
        $this->assertSame(0, FormSubmission::query()->count());
    }

    public function test_logging_in_claims_the_guest_draft(): void
    {
        $draft = PostDraft::factory()->filled()->create();
        $user = User::factory()->create();
        FormFunnelEvent::factory()->forEvent($draft->event_id)->quick()->create();

        $this->withCookie(QuickPostDrafts::COOKIE, $draft->event_id)
            ->post(route('login'), ['email' => $user->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
        $this->assertSame($user->id, $draft->refresh()->user_id);
        $this->assertSame([$user->id], FormFunnelEvent::query()->where('event_id', $draft->event_id)->pluck('user_id')->unique()->values()->all());
        $this->assertTrue(FormFunnelEvent::query()->where('event_id', $draft->event_id)->where('stage', FormFunnelStage::Claimed)->exists());
    }

    public function test_a_draft_already_claimed_stays_with_its_account(): void
    {
        $owner = User::factory()->create();
        $draft = PostDraft::factory()->ownedBy($owner)->filled()->create();
        $user = User::factory()->create();

        $this->withCookie(QuickPostDrafts::COOKIE, $draft->event_id)
            ->post(route('login'), ['email' => $user->email, 'password' => 'password']);

        $this->assertSame($owner->id, $draft->refresh()->user_id);
    }

    public function test_the_ready_account_publishes_its_filled_draft_by_itself(): void
    {
        $user = User::factory()->create();
        $photo = 'photo_'.md5('mishi').'.jpg';
        $draft = PostDraft::factory()->ofType(FormType::FOUND_CAT)->ownedBy($user)->filled(['uploaded_photos' => [$photo]])->create();
        Storage::disk('public')->put('uploads/'.$draft->event_id.'/'.$photo, 'fake');

        $this->actingAs($user)
            ->get(route('quick-post.found.resume'))
            ->assertRedirect(route('submissions.complete', ['token' => $draft->event_id]));

        $this->assertSame($user->id, FormSubmission::query()->sole()->user_id);
    }

    public function test_resuming_a_draft_that_cannot_go_out_returns_to_the_form_with_the_reason(): void
    {
        $user = User::factory()->create();
        PostDraft::factory()->ofType(FormType::FOUND_CAT)->ownedBy($user)->filled()->create();

        $this->actingAs($user)
            ->get(route('quick-post.found.resume'))
            ->assertRedirect(route('quick-post.found.create', ['species' => 'gato']))
            ->assertSessionHasErrors('uploaded_photos');

        $this->assertSame(0, FormSubmission::query()->count());
    }

    public function test_resuming_without_a_draft_starts_over(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('quick-post.lost.resume'))
            ->assertRedirect(route('quick-post.lost'));
    }

    public function test_verifying_the_email_on_another_device_returns_to_the_form(): void
    {
        $user = User::factory()->unverified()->create();
        PostDraft::factory()->ownedBy($user)->filled()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)->get($url)->assertRedirect(route('quick-post.lost.resume'));
    }

    public function test_a_verified_account_publishes_in_one_go(): void
    {
        $user = User::factory()->create(['name' => 'Ana Gómez']);
        $draft = $this->openAs($user, 'lost', 'perro');

        $this->actingAs($user)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft))
            ->assertRedirect(route('submissions.complete', ['token' => $draft->event_id]));

        $submission = FormSubmission::query()->where('event_id', $draft->event_id)->sole();
        $payload = $submission->getPayload();

        $this->assertSame(FormType::LOST_DOG->value, $submission->type);
        $this->assertSame('quick-lost-v1', $submission->form_id);
        $this->assertSame($user->id, $submission->user_id);
        $this->assertSame('Ana Gómez', $payload['contact_name']);
        $this->assertSame($user->email, $payload['contact_email']);
        $this->assertSame('2214567890', $payload['contact_phone']);
        $this->assertSame('Toby', $payload['pet_name']);
        $this->assertSame('', $payload['location_zone']);
        $this->assertNull($payload['location_street']);
        $this->assertCount(1, $payload['uploaded_photos']);

        $this->assertSame('2214567890', $user->refresh()->phone);
        $this->assertNotNull($draft->refresh()->submitted_at);
        $this->assertSame($submission->id, $draft->form_submission_id);
        Queue::assertPushed(ProcessFormSubmissionJob::class);
        $this->assertTrue(FormFunnelEvent::query()->where('event_id', $draft->event_id)->where('stage', FormFunnelStage::Submitted)->exists());
    }

    public function test_the_form_sends_itself_in_the_background_and_is_told_where_to_go(): void
    {
        $user = User::factory()->create();
        $draft = $this->openAs($user, 'lost', 'perro');

        $this->actingAs($user)
            ->postJson(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft))
            ->assertOk()
            ->assertExactJson(['redirect' => route('submissions.complete', ['token' => $draft->event_id])]);

        $this->assertNotNull($draft->refresh()->submitted_at);
    }

    public function test_a_missed_answer_comes_back_as_field_errors_without_leaving_the_page(): void
    {
        $user = User::factory()->create();
        $draft = $this->openAs($user, 'lost', 'perro');

        $this->actingAs($user)
            ->postJson(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, ['collar' => null, 'storytelling' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['collar', 'storytelling']);

        $this->assertNull($draft->refresh()->payload);
    }

    public function test_a_form_for_another_draft_sent_in_the_background_goes_back_to_the_form_with_the_reason(): void
    {
        $user = User::factory()->create();
        $draft = $this->openAs($user, 'lost', 'perro');
        $otherEventId = date('Ymd').'-LD-'.Str::random(20);
        $payload = $this->payload($draft);
        Storage::disk('public')->put('uploads/'.$otherEventId.'/'.$payload['uploaded_photos'][0], 'fake');

        $this->actingAs($user)
            ->postJson(route('quick-post.lost.store', ['species' => 'perro']), ['event_id' => $otherEventId] + $payload)
            ->assertOk()
            ->assertExactJson(['redirect' => route('quick-post.lost.create', ['species' => 'perro'])]);

        $this->actingAs($user)
            ->get(route('quick-post.lost.create', ['species' => 'perro']))
            ->assertSee('El formulario venció. Revisá los datos y volvé a enviarlo.');
    }

    public function test_every_question_has_a_place_for_its_error(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('quick-post.lost.create', ['species' => 'perro']))
            ->assertSee('x-data="quickPostForm()"', false)
            ->assertSee('data-field="general"', false)
            ->assertSee('data-field="uploaded_photos"', false)
            ->assertSee('data-field="pet_name"', false)
            ->assertSee('data-field="pet_gender"', false)
            ->assertSee('data-field="day month year"', false)
            ->assertSee('data-field="location_state"', false)
            ->assertSee('data-field="location_city"', false)
            ->assertSee('data-field="storytelling"', false)
            ->assertSee('data-field="collar"', false)
            ->assertSee('data-field="contact_phone"', false);
    }

    public function test_a_found_pet_needs_no_name_and_may_have_an_unknown_sex(): void
    {
        $user = User::factory()->create();
        $draft = $this->openAs($user, 'found', 'gato');

        $this->actingAs($user)
            ->post(route('quick-post.found.store', ['species' => 'gato']), $this->payload($draft, ['pet_name' => null, 'pet_gender' => 'U']))
            ->assertRedirect(route('submissions.complete', ['token' => $draft->event_id]));

        $submission = FormSubmission::query()->sole();
        $this->assertSame(FormType::FOUND_CAT->value, $submission->type);
        $this->assertSame('quick-found-v1', $submission->form_id);
        $this->assertSame('', $submission->getPayload()['pet_name']);
        $this->assertSame('U', $submission->getPayload()['pet_gender']);
    }

    public function test_a_lost_pet_needs_a_name_and_a_known_sex(): void
    {
        $user = User::factory()->create();
        $draft = $this->openAs($user, 'lost', 'perro');

        $this->actingAs($user)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, ['pet_name' => '', 'pet_gender' => 'U']))
            ->assertSessionHasErrors(['pet_name', 'pet_gender']);
    }

    public function test_the_minimum_is_one_photo_a_place_a_story_the_collar_and_a_phone(): void
    {
        $user = User::factory()->create();
        $draft = $this->openAs($user, 'lost', 'perro');

        $this->actingAs($user)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), ['event_id' => $draft->event_id])
            ->assertSessionHasErrors(['uploaded_photos', 'pet_gender', 'day', 'location_state', 'location_city', 'storytelling', 'collar', 'contact_phone']);

        $this->assertSame(0, FormSubmission::query()->count());
    }

    public function test_a_pin_outside_argentina_or_half_a_pin_is_rejected(): void
    {
        $user = User::factory()->create();
        $draft = $this->openAs($user, 'lost', 'perro');

        $this->actingAs($user)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, ['location_lat' => 40.4168, 'location_lng' => -3.7038]))
            ->assertSessionHasErrors(['location_lat', 'location_lng']);

        $this->actingAs($user)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, ['location_lat' => -34.92]))
            ->assertSessionHasErrors('location_lng');
    }

    public function test_an_error_on_a_field_the_page_does_not_show_still_reaches_the_family(): void
    {
        $user = User::factory()->create();
        $draft = $this->openAs($user, 'lost', 'perro');

        $page = $this->actingAs($user)
            ->followingRedirects()
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, ['location_lat' => -34.92]));

        $page->assertOk()
            ->assertSee('Tu aviso todavía no se publicó. Revisá esto y tocá Publicar otra vez:')
            ->assertSee('El punto del mapa quedó a medias. Volvé a marcarlo o quitá el pin.');
        $this->assertSame(0, FormSubmission::query()->count());
    }

    public function test_the_pin_is_kept_with_the_draft(): void
    {
        $this->get(route('quick-post.lost.create', ['species' => 'perro']));
        $draft = PostDraft::query()->sole();

        $this->withCookie(QuickPostDrafts::COOKIE, $draft->event_id)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, ['location_lat' => -34.9214521, 'location_lng' => -57.9545881, 'account' => 'google']));

        $this->assertEqualsWithDelta(-34.9214521, (float) $draft->refresh()->payload['location_lat'], 0.0000001);

        $this->withCookie(QuickPostDrafts::COOKIE, $draft->event_id)
            ->get(route('quick-post.lost.create', ['species' => 'perro']))
            ->assertViewHas('pin', fn (array $pin) => (float) $pin['lat'] === -34.9214521);
    }

    public function test_the_map_loads_only_with_a_browser_key(): void
    {
        config(['services.google.apikey-js' => null]);
        $this->get(route('quick-post.lost.create', ['species' => 'perro']))
            ->assertDontSee('maps.googleapis.com', false)
            ->assertSee('id="location_state"', false);

        config(['services.google.apikey-js' => 'browser-key']);
        $this->get(route('quick-post.lost.create', ['species' => 'perro']))
            ->assertSee('maps/api/js?key=browser-key&libraries=places', false);
    }

    public function test_a_collar_needs_the_chapita_answer(): void
    {
        $user = User::factory()->create();
        $draft = $this->openAs($user, 'lost', 'perro');

        $this->actingAs($user)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, ['collar' => 'Y']))
            ->assertSessionHasErrors('idtag');
    }

    public function test_a_future_date_is_rejected(): void
    {
        $user = User::factory()->create();
        $draft = $this->openAs($user, 'lost', 'perro');
        $tomorrow = now()->addDay();

        $this->actingAs($user)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, [
                'day' => $tomorrow->day, 'month' => $tomorrow->month, 'year' => $tomorrow->year,
            ]))
            ->assertSessionHasErrors('day');
    }

    public function test_the_phone_is_typed_once_and_read_back(): void
    {
        $user = User::factory()->create();
        $draft = $this->openAs($user, 'lost', 'perro');

        $this->actingAs($user)
            ->get(route('quick-post.lost.create', ['species' => 'perro']))
            ->assertDontSee('contact_phone_confirmation', false)
            ->assertSee('data-phone-read-back', false)
            ->assertSee('function formatArgentinePhone', false);

        $this->actingAs($user)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, ['contact_phone' => '1123456789']))
            ->assertSessionHasNoErrors();

        $this->assertSame('1123456789', $user->refresh()->phone);
    }

    public function test_the_phone_on_the_account_is_offered_again(): void
    {
        $user = User::factory()->create();
        $user->phone = '2214567890';
        $user->save();

        $this->actingAs($user)
            ->get(route('quick-post.lost.create', ['species' => 'perro']))
            ->assertViewHas('knownPhone', '2214567890');
    }

    public function test_staged_photos_are_restored_once_on_the_resumed_form(): void
    {
        $user = User::factory()->create();
        $draft = PostDraft::factory()->ofType(FormType::LOST_DOG)->ownedBy($user)->filled()->create();
        $photo = 'photo_'.md5('toby').'.jpg';
        Storage::disk('public')->put('uploads/'.$draft->event_id.'/'.$photo, 'fake');

        $response = $this->actingAs($user)
            ->withCookie(QuickPostDrafts::COOKIE, $draft->event_id)
            ->get(route('quick-post.lost.create', ['species' => 'perro']))
            ->assertOk();

        $this->assertCount(1, $response->viewData('stagedPhotos'));
        $response->assertDontSee('x-init="init()"', false);
    }

    public function test_an_incomplete_phone_is_rejected(): void
    {
        $user = User::factory()->create();
        $draft = $this->openAs($user, 'lost', 'perro');

        $this->actingAs($user)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft, ['contact_phone' => '4567890']))
            ->assertSessionHasErrors('contact_phone');
    }

    public function test_quick_posts_are_capped_per_day(): void
    {
        $user = User::factory()->create();
        FormSubmission::factory()->count(3)->create(['user_id' => $user->id, 'form_id' => 'quick-found-v1']);
        $draft = $this->openAs($user, 'found', 'perro');

        $this->actingAs($user)
            ->post(route('quick-post.found.store', ['species' => 'perro']), $this->payload($draft))
            ->assertSessionHasErrors('quick_post');

        $this->assertNull($draft->refresh()->submitted_at);
    }

    public function test_yesterdays_quick_posts_do_not_count_today(): void
    {
        $user = User::factory()->create();
        FormSubmission::factory()->count(3)->create(['user_id' => $user->id, 'form_id' => 'quick-found-v1', 'created_at' => now()->subDay()]);
        $draft = $this->openAs($user, 'found', 'perro');

        $this->actingAs($user)
            ->post(route('quick-post.found.store', ['species' => 'perro']), $this->payload($draft))
            ->assertSessionHasNoErrors();
    }

    public function test_the_one_free_lost_post_still_applies(): void
    {
        $user = User::factory()->create(['free_lost_post_allowance' => 0]);
        $draft = $this->openAs($user, 'lost', 'perro');

        $this->actingAs($user)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft))
            ->assertSessionHasErrors('quick_post');

        $this->assertSame(0, FormSubmission::query()->count());
    }

    public function test_a_form_for_another_draft_is_not_published(): void
    {
        $user = User::factory()->create();
        $draft = $this->openAs($user, 'lost', 'perro');

        $otherEventId = date('Ymd').'-LD-'.Str::random(20);
        $payload = $this->payload($draft);
        Storage::disk('public')->put('uploads/'.$otherEventId.'/'.$payload['uploaded_photos'][0], 'fake');

        $this->actingAs($user)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), ['event_id' => $otherEventId] + $payload)
            ->assertRedirect(route('quick-post.lost.create', ['species' => 'perro']))
            ->assertSessionHasErrors('quick_post');

        $this->assertSame(0, FormSubmission::query()->count());
    }

    public function test_an_unverified_account_publishes_before_confirming(): void
    {
        $user = User::factory()->unverified()->create();
        $draft = $this->openAs($user, 'lost', 'perro');

        $this->actingAs($user)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft))
            ->assertRedirect(route('submissions.complete', ['token' => $draft->event_id]));

        $this->assertSame($user->id, FormSubmission::query()->sole()->user_id);
    }

    public function test_with_publishing_before_confirming_off_the_draft_waits_for_the_email(): void
    {
        QuickPostSettings::fake(['enabled' => true, 'dailyLimit' => 3, 'publishBeforeVerify' => false]);
        $user = User::factory()->unverified()->create();
        $draft = $this->openAs($user, 'lost', 'perro');

        $this->actingAs($user)
            ->post(route('quick-post.lost.store', ['species' => 'perro']), $this->payload($draft))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('url.intended', route('quick-post.lost.resume'));

        $this->assertSame($user->id, $draft->refresh()->user_id);
        $this->assertNotNull($draft->payload);
        $this->assertSame(0, FormSubmission::query()->count());

        $this->actingAs($user)
            ->get(route('quick-post.lost.resume'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_with_the_switch_on_the_wizard_buttons_lead_to_the_quick_form(): void
    {
        $this->get(route('lost-dogs.create', ['ref' => 'como-funciona']))
            ->assertRedirect(route('quick-post.lost.create', ['species' => 'perro', 'ref' => 'como-funciona']));
        $this->get(route('found-cats.create'))
            ->assertRedirect(route('quick-post.found.create', ['species' => 'gato']));
    }

    public function test_the_wizard_stays_one_link_away(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('lost-dogs.create', ['completo' => 1]))
            ->assertOk()
            ->assertViewIs('forms.lost.dogs.form');
    }

    public function test_with_the_switch_off_the_wizard_buttons_are_unchanged(): void
    {
        QuickPostSettings::fake(['enabled' => false, 'dailyLimit' => 3, 'publishBeforeVerify' => true]);

        $this->get(route('lost-dogs.create'))->assertRedirect(route('login'));
    }

    public function test_drafts_nobody_published_are_pruned_with_their_photos(): void
    {
        $stale = PostDraft::factory()->create(['updated_at' => now()->subDays(PostDraft::RETENTION_DAYS + 1)]);
        Storage::disk('public')->put('uploads/'.$stale->event_id.'/photo_'.md5('a').'.jpg', 'x');
        $published = PostDraft::factory()->submitted()->create(['updated_at' => now()->subDays(PostDraft::RETENTION_DAYS + 1)]);
        Storage::disk('public')->put('uploads/'.$published->event_id.'/photo_'.md5('b').'.jpg', 'x');
        $fresh = PostDraft::factory()->create();

        $this->artisan('model:prune', ['--model' => [PostDraft::class]])->assertSuccessful();

        $this->assertModelMissing($stale);
        $this->assertModelMissing($published);
        $this->assertModelExists($fresh);
        $this->assertSame([], Storage::disk('public')->allFiles('uploads/'.$stale->event_id));
        $this->assertCount(1, Storage::disk('public')->allFiles('uploads/'.$published->event_id));
    }

    private function openAs(User $user, string $kind, string $species): PostDraft
    {
        $this->actingAs($user)->get(route('quick-post.'.$kind.'.create', ['species' => $species]))->assertOk();

        return PostDraft::query()->latest('id')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(PostDraft $draft, array $overrides = []): array
    {
        $photo = 'photo_'.md5(Str::random(16)).'.jpg';
        Storage::disk('public')->put('uploads/'.$draft->event_id.'/'.$photo, 'fake-'.$photo);

        return array_merge([
            'event_id' => $draft->event_id,
            'uploaded_photos' => [$photo],
            'pet_name' => 'Toby',
            'pet_gender' => 'M',
            'day' => now()->day,
            'month' => now()->month,
            'year' => now()->year,
            'location_state' => 'Buenos Aires',
            'location_city' => 'La Plata',
            'storytelling' => 'Se escapó del patio cuando entró el repartidor y salió corriendo hacia la avenida.',
            'collar' => 'N',
            'contact_phone' => '2214567890',
        ], $overrides);
    }

    /**
     * @return array<string, string>
     */
    private function newAccount(): array
    {
        return [
            'account_email' => 'ana@example.com',
            'account_password' => 'una-clave-larga',
            'account_name' => 'Ana Gómez',
        ];
    }

    private function operator(): User
    {
        $user = User::factory()->create();
        Permission::findOrCreate('system');
        $user->givePermissionTo('system');

        return $user;
    }
}
