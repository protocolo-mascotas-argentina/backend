<?php

namespace Tests\Feature\MobileApp;

use App\Actions\GeoCodeLocation;
use App\Enums\BannedIdentifierType;
use App\Events\PetReunited;
use App\Events\PostDesisted;
use App\Http\Controllers\API\V1\AppCaseController;
use App\Http\Controllers\MobileApp\AppCaseLinkController;
use App\Http\Requests\MobileApp\StoreAppCaseRequest;
use App\Jobs\ProcessFormSubmissionJob;
use App\Mail\AppCaseVerificationCode;
use App\Models\AppCaseSubmission;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\PostDraft;
use App\Models\PostVelita;
use App\Models\User;
use App\Services\Bans\BanList;
use App\Services\MobileApp\AppCaseClosing;
use App\Services\MobileApp\AppCaseHeartbeat;
use App\Services\MobileApp\AppCaseSignature;
use App\Services\MobileApp\AppCaseSubmissions;
use App\Services\Process\ProcessFoundCat;
use App\Services\Process\ProcessLostDog;
use App\Services\QuickPost\QuickPostPublisher;
use App\Settings\MobileAppSettings;
use App\Settings\VelitaSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * A case sent from the phone app is published only once its family confirms
 * the e-mail, through the same quick post pipeline, and only the phone that
 * sent it can close it.
 */
#[CoversClass(AppCaseController::class)]
#[CoversClass(AppCaseLinkController::class)]
#[CoversClass(AppCaseSubmissions::class)]
#[CoversClass(AppCaseClosing::class)]
#[CoversClass(AppCaseHeartbeat::class)]
#[CoversClass(AppCaseSignature::class)]
class AppCaseSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private string $secretKey;

    private string $authorKey;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Queue::fake();
        Mail::fake();
        MobileAppSettings::fake(['acceptSubmissions' => true]);
        config(['biz.pet_attributes.ai_enabled' => false]);

        $geocoder = Mockery::mock(GeoCodeLocation::class);
        $geocoder->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $geocoder);

        $pair = sodium_crypto_sign_keypair();
        $this->secretKey = sodium_crypto_sign_secretkey($pair);
        $this->authorKey = AppCaseSignature::toBase64Url(sodium_crypto_sign_publickey($pair));
    }

    public function test_the_app_reads_whether_submissions_are_open(): void
    {
        $this->getJson(route('api.v1.app-cases.config'))
            ->assertOk()
            ->assertJson(['accepting' => true, 'terms_url' => route('terms')]);

        MobileAppSettings::fake(['acceptSubmissions' => false]);

        $this->getJson(route('api.v1.app-cases.config'))->assertJson(['accepting' => false]);
    }

    public function test_a_sent_case_waits_for_the_code_and_publishes_nothing(): void
    {
        $response = $this->submit()->assertCreated()->assertJson(['status' => 'pending', 'email' => 'a••@example.com']);

        $submission = AppCaseSubmission::findByToken($response->json('token'));
        $this->assertNotNull($submission);
        $this->assertNull($submission->verified_at);
        $this->assertSame(0, FormSubmission::query()->count());
        $this->assertSame(0, User::query()->count());
        $this->assertCount(3, Storage::disk('public')->files('uploads/'.$submission->postDraft->event_id));
        Queue::assertNotPushed(ProcessFormSubmissionJob::class);
        Mail::assertQueued(AppCaseVerificationCode::class, fn (AppCaseVerificationCode $mail) => $mail->hasTo('ana@example.com'));
    }

    public function test_a_webp_photo_from_the_phone_is_staged_as_jpeg(): void
    {
        $submission = AppCaseSubmission::findByToken($this->submit(photoName: 'toby.webp')->assertCreated()->json('token'));

        $files = Storage::disk('public')->files('uploads/'.$submission->postDraft->event_id);
        $this->assertCount(3, $files);
        $this->assertMatchesRegularExpression('/photo_[a-f0-9]{32}\.jpg$/', $files[0]);
        $this->assertSame("\xFF\xD8", substr((string) Storage::disk('public')->get($files[0]), 0, 2));
    }

    public function test_cases_are_refused_while_the_switch_is_off(): void
    {
        MobileAppSettings::fake(['acceptSubmissions' => false]);

        $this->submit()->assertUnprocessable()->assertJsonValidationErrors('case');
        $this->assertSame(0, AppCaseSubmission::query()->count());
    }

    public function test_a_case_signed_by_another_key_is_refused(): void
    {
        $other = sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair());

        $this->submit(secretKey: $other)->assertUnprocessable()->assertJsonValidationErrors('sig');
    }

    public function test_an_old_signature_is_refused(): void
    {
        $this->submit(time: now()->subMinutes(11)->getTimestampMs())->assertUnprocessable()->assertJsonValidationErrors('sig');
    }

    public function test_a_case_needs_three_different_photos(): void
    {
        $this->submit(photos: 2)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['photos' => StoreAppCaseRequest::FEW_PHOTOS]);
        $this->submit(['kind' => 'F', 'name' => null], photos: 1)->assertUnprocessable()->assertJsonValidationErrors('photos');
        $this->submit(samePhoto: true)->assertUnprocessable()->assertJsonValidationErrors(['photos' => StoreAppCaseRequest::FEW_PHOTOS]);

        $this->assertSame(0, AppCaseSubmission::query()->count());
        $this->assertSame(0, PostDraft::query()->count());
        $this->assertSame([], Storage::disk('public')->directories('uploads'));
    }

    public function test_a_lost_case_needs_a_name_and_a_story(): void
    {
        $this->submit(['name' => null, 'desc' => 'se perdió'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['case_data.name', 'case_data.desc']);
    }

    public function test_a_case_needs_size_colour_and_a_locality(): void
    {
        $this->submit(['size' => null, 'colors' => [], 'city' => '  '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['case_data.size', 'case_data.colors', 'case_data.city']);
        $this->submit(['city' => null])->assertUnprocessable()->assertJsonValidationErrors('case_data.city'); // a map point is not enough
    }

    public function test_a_lost_case_needs_its_sex_but_a_found_one_may_not_know_it(): void
    {
        $this->submit(['sex' => 'U'])->assertUnprocessable()->assertJsonValidationErrors('case_data.sex');
        $this->submit(['kind' => 'F', 'name' => null, 'sex' => 'U'])->assertCreated();
    }

    public function test_one_case_of_each_kind_may_wait_per_email(): void
    {
        $this->submit()->assertCreated();

        $this->submit(['id' => $this->ulid('B')])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->submit(['id' => $this->ulid('C'), 'kind' => 'F'])->assertCreated();
    }

    public function test_sending_the_same_case_again_hands_a_new_token_for_it(): void
    {
        $first = $this->submit()->json('token');
        $second = $this->submit()->assertCreated()->json('token');

        $this->assertNotSame($first, $second);
        $this->assertSame(1, AppCaseSubmission::query()->count());
        $this->assertNull(AppCaseSubmission::findByToken($first));
        $this->assertNotNull(AppCaseSubmission::findByToken($second));
        Mail::assertQueued(AppCaseVerificationCode::class, 1);
    }

    public function test_an_account_that_already_used_its_free_lost_post_is_told_at_once(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        LostPet::factory()->create(['user_id' => $user->id]);

        $this->submit()->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_a_banned_email_is_refused(): void
    {
        app(BanList::class)->add(BannedIdentifierType::Email, 'ana@example.com', 'spam');

        $this->submit()->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_a_wrong_code_counts_down_and_then_dies(): void
    {
        $token = $this->submit()->json('token');

        $this->verify($token, '000000')->assertUnprocessable()->assertJsonFragment(['code' => ['El código no coincide. Te quedan 4 intentos.']]);

        foreach (range(1, 4) as $ignored) {
            $this->verify($token, '000000');
        }

        $this->verify($token, $this->codeFor($token))->assertUnprocessable()->assertJsonFragment(['code' => ['Ese código ya no sirve. Pedí uno nuevo.']]);
    }

    public function test_an_expired_code_asks_for_a_new_one(): void
    {
        $token = $this->submit()->json('token');
        $code = $this->codeFor($token);

        $this->travel(AppCaseSubmissions::CODE_MINUTES + 1)->minutes();

        $this->verify($token, $code)->assertUnprocessable()->assertJsonFragment(['code' => ['El código venció. Pedí uno nuevo.']]);
    }

    public function test_resending_mails_a_new_code_a_few_times(): void
    {
        $token = $this->submit()->json('token');

        foreach (range(1, AppCaseSubmissions::MAX_RESENDS) as $ignored) {
            $this->postJson(route('api.v1.app-cases.resend', $token))->assertOk();
        }

        $this->travel(2)->minutes();

        $this->postJson(route('api.v1.app-cases.resend', $token))->assertUnprocessable();
        Mail::assertQueued(AppCaseVerificationCode::class, 1 + AppCaseSubmissions::MAX_RESENDS);
    }

    public function test_the_right_code_creates_a_verified_account_and_publishes_through_the_quick_post(): void
    {
        $token = $this->submit()->json('token');

        $this->verify($token, $this->codeFor($token))->assertOk()->assertJson(['status' => 'publishing']);

        $user = User::query()->where('email', 'ana@example.com')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertSame('Familia de Toby', $user->name);

        $formSubmission = FormSubmission::query()->firstOrFail();
        $this->assertSame(QuickPostPublisher::APP_FORM_ID_PREFIX.'lost-v1', $formSubmission->form_id);
        $this->assertSame($user->id, $formSubmission->user_id);
        $this->assertNotNull(PostDraft::query()->firstOrFail()->submitted_at);
        Queue::assertPushed(ProcessFormSubmissionJob::class);

        resolve(ProcessLostDog::class)->execute($formSubmission);

        $post = $formSubmission->refresh()->reportable;
        $this->assertInstanceOf(LostPet::class, $post);
        $this->assertSame(3, (int) $post->privacy_level);
        $this->assertNull($post->contact->mobile);
        $this->assertSame('Toby', $post->petable->name);
        $this->assertSame(4, $post->petable->size);
        $this->assertSame('#000000', $post->petable->coat_color_1);
        $this->assertEqualsWithDelta(-34.921, (float) $post->location->lat, 0.0001);

        $this->getJson(route('api.v1.app-cases.show', $token))->assertOk()->assertJson([
            'status' => 'published',
            'pet_id' => $post->petable_id,
            'url' => route('pet.profile', $post->petable_id),
            'post_status' => 'active',
        ]);
    }

    public function test_a_found_case_with_a_phone_and_public_privacy_keeps_both(): void
    {
        $token = $this->submit(['kind' => 'F', 'sp' => 'C', 'name' => null, 'sex' => 'U'], phone: '2214567890', privacy: 1)->json('token');
        $this->verify($token, $this->codeFor($token))->assertOk();

        $formSubmission = FormSubmission::query()->firstOrFail();
        resolve(ProcessFoundCat::class)->execute($formSubmission);

        $post = $formSubmission->refresh()->reportable;
        $this->assertSame(1, (int) $post->privacy_level);
        $this->assertSame('2214567890', $post->contact->mobile);
    }

    public function test_an_existing_account_gets_the_post_and_keeps_its_phone(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'ana@example.com', 'phone' => '1155554444']);

        $token = $this->submit()->json('token');
        $this->verify($token, $this->codeFor($token))->assertOk();

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('1155554444', $user->phone);
        $this->assertSame($user->id, FormSubmission::query()->firstOrFail()->user_id);
        $this->assertSame(1, User::query()->count());
    }

    public function test_the_email_link_publishes_and_logs_in(): void
    {
        $token = $this->submit()->json('token');
        $submission = AppCaseSubmission::findByToken($token);

        $url = URL::temporarySignedRoute('mobile-app.cases.verify', now()->addHour(), ['submission' => $submission->id]);

        $this->get($url)->assertRedirect(route('submissions.complete', ['token' => $submission->postDraft->event_id]));

        $this->assertAuthenticatedAs(User::query()->where('email', 'ana@example.com')->firstOrFail());
        $this->assertNotNull($submission->refresh()->verified_at);
    }

    public function test_an_unsigned_link_does_nothing(): void
    {
        $submission = AppCaseSubmission::findByToken($this->submit()->json('token'));

        $this->get(route('mobile-app.cases.verify', ['submission' => $submission->id]))->assertForbidden();
        $this->assertNull($submission->refresh()->verified_at);
    }

    public function test_the_phone_that_sent_it_closes_the_post_as_reunited(): void
    {
        Event::fake([PetReunited::class]);
        $token = $this->publishedToken();

        $this->close($token, 'R')->assertOk()->assertJson(['status' => 'closed', 'post_status' => 'reunited']);

        $post = LostPet::query()->firstOrFail();
        $this->assertSame(PostStatus::REUNITED->value, $post->status);
        $this->assertNotNull($post->reunited_pet_id);
        Event::assertDispatched(PetReunited::class);
    }

    public function test_closing_as_desisted_fires_the_usual_event(): void
    {
        Event::fake([PostDesisted::class]);
        $token = $this->publishedToken();

        $this->close($token, 'I')->assertOk();

        $this->assertSame(PostStatus::DESISTED->value, LostPet::query()->firstOrFail()->status);
        Event::assertDispatched(PostDesisted::class);
    }

    public function test_another_phone_cannot_close_the_post(): void
    {
        $token = $this->publishedToken();
        $pair = sodium_crypto_sign_keypair();
        $this->secretKey = sodium_crypto_sign_secretkey($pair);
        $this->authorKey = AppCaseSignature::toBase64Url(sodium_crypto_sign_publickey($pair));

        $this->close($token, 'R')->assertUnprocessable()->assertJsonValidationErrors('sig');
        $this->assertSame(PostStatus::ACTIVE->value, LostPet::query()->firstOrFail()->status);
    }

    public function test_a_post_already_closed_on_the_site_is_left_alone(): void
    {
        Event::fake([PetReunited::class]);
        $token = $this->publishedToken();
        LostPet::query()->update(['status' => PostStatus::DESISTED->value]);

        $this->close($token, 'R')->assertOk()->assertJson(['post_status' => 'closed']);

        $this->assertSame(PostStatus::DESISTED->value, LostPet::query()->firstOrFail()->status);
        Event::assertNotDispatched(PetReunited::class);
    }

    public function test_a_heartbeat_lights_a_velita_and_keeps_the_post_alive(): void
    {
        $this->velitas(enabled: true);
        $token = $this->publishedToken();
        LostPet::query()->update(['last_heartbeat_at' => now()->subWeek(), 'bumped_at' => now()->subWeek()]);

        $response = $this->heartbeat($token)->assertOk()->assertJson(['status' => 'published', 'post_status' => 'active']);

        $post = LostPet::query()->firstOrFail();
        $this->assertSame(1, PostVelita::query()->forPost($post)->count());
        $this->assertTrue($post->last_heartbeat_at->isToday());
        $this->assertNotNull($response->json('heartbeat_at'));
    }

    public function test_a_heartbeat_inside_the_cooldown_still_keeps_the_post_alive(): void
    {
        $this->velitas(enabled: true);
        $token = $this->publishedToken();
        $this->heartbeat($token)->assertOk();
        LostPet::query()->update(['last_heartbeat_at' => now()->subDay()]);

        $this->heartbeat($token)->assertOk();

        $post = LostPet::query()->firstOrFail();
        $this->assertSame(1, PostVelita::query()->forPost($post)->count());
        $this->assertTrue($post->last_heartbeat_at->isToday());
    }

    public function test_a_heartbeat_with_velitas_off_keeps_the_post_alive_without_one(): void
    {
        $this->velitas(enabled: false);
        $token = $this->publishedToken();
        LostPet::query()->update(['last_heartbeat_at' => now()->subWeek()]);

        $this->heartbeat($token)->assertOk();

        $this->assertSame(0, PostVelita::query()->count());
        $this->assertTrue(LostPet::query()->firstOrFail()->last_heartbeat_at->isToday());
    }

    public function test_another_phone_cannot_send_a_heartbeat(): void
    {
        $this->velitas(enabled: true);
        $token = $this->publishedToken();
        $this->secretKey = sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair());

        $this->heartbeat($token)->assertUnprocessable()->assertJsonValidationErrors('sig');
        $this->assertSame(0, PostVelita::query()->count());
    }

    public function test_a_heartbeat_leaves_a_post_closed_on_the_site_closed(): void
    {
        $this->velitas(enabled: true);
        $token = $this->publishedToken();
        LostPet::query()->update(['status' => PostStatus::DESISTED->value]);

        $this->heartbeat($token)->assertOk()->assertJson(['post_status' => 'closed']);

        $this->assertSame(PostStatus::DESISTED->value, LostPet::query()->firstOrFail()->status);
        $this->assertSame(0, PostVelita::query()->count());
    }

    public function test_a_heartbeat_before_publishing_is_refused(): void
    {
        $token = $this->submit()->json('token');

        $this->heartbeat($token)->assertUnprocessable();
    }

    public function test_unknown_tokens_are_not_found(): void
    {
        $this->getJson(route('api.v1.app-cases.show', 'nope'))->assertNotFound();
    }

    public function test_cases_nobody_confirmed_are_purged_with_their_photos(): void
    {
        $submission = AppCaseSubmission::findByToken($this->submit()->json('token'));
        $folder = 'uploads/'.$submission->postDraft->event_id;

        $this->travel(AppCaseSubmission::RETENTION_DAYS + 1)->days();
        $this->artisan('model:prune', ['--model' => [AppCaseSubmission::class]])->assertSuccessful();

        $this->assertSame(0, AppCaseSubmission::query()->count());
        $this->assertSame(0, PostDraft::query()->count());
        $this->assertFalse(Storage::disk('public')->exists($folder));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function submit(array $overrides = [], ?string $phone = null, ?int $privacy = null, ?string $secretKey = null, ?int $time = null, string $photoName = 'toby.jpg', int $photos = 3, bool $samePhoto = false): TestResponse
    {
        $case = json_encode(array_merge([
            'id' => $this->ulid('A'),
            'kind' => 'L',
            'sp' => 'D',
            'name' => 'Toby',
            'sex' => 'M',
            'size' => 4,
            'coat' => 1,
            'colors' => ['#000000'],
            'desc' => 'Se escapó por el portón el domingo a la tarde, tiene miedo a los ruidos.',
            'date' => now()->subDays(2)->format('Y-m-d'),
            'state' => 'Buenos Aires',
            'city' => 'La Plata',
            'lat' => -34.921,
            'lng' => -57.954,
            'collar' => 'N',
        ], $overrides));

        // Different sizes make different pictures; the site drops repeats.
        $files = array_map(fn (int $i) => $this->photo($photoName, $samePhoto ? 0 : $i), range(0, $photos - 1));
        $time ??= now()->getTimestampMs();
        $email = 'ana@example.com';

        $message = AppCaseSignature::message('submit', $this->authorKey, $time, [
            hash('sha256', (string) $case),
            $email,
            $phone ?? '',
            $privacy === null ? '' : (string) $privacy,
            implode(',', array_map(fn ($file) => (string) hash_file('sha256', $file->getRealPath()), $files)),
        ]);

        return $this->post(route('api.v1.app-cases.store'), array_filter([
            'au' => $this->authorKey,
            't' => $time,
            'sig' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($message, $secretKey ?? $this->secretKey)),
            'case' => $case,
            'email' => $email,
            'phone' => $phone,
            'privacy' => $privacy,
            'photos' => $files,
        ], fn ($value) => $value !== null), ['Accept' => 'application/json']);
    }

    private function verify(string $token, string $code): TestResponse
    {
        return $this->postJson(route('api.v1.app-cases.verify', $token), ['code' => $code]);
    }

    private function close(string $token, string $status): TestResponse
    {
        $submission = AppCaseSubmission::findByToken($token);
        $time = now()->getTimestampMs();
        $message = AppCaseSignature::message('close', $this->authorKey, $time, [$submission->case_id, $status]);

        return $this->postJson(route('api.v1.app-cases.close', $token), [
            'au' => $this->authorKey,
            't' => $time,
            'sig' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($message, $this->secretKey)),
            'status' => $status,
        ]);
    }

    private function heartbeat(string $token): TestResponse
    {
        $submission = AppCaseSubmission::findByToken($token);
        $time = now()->getTimestampMs();
        $message = AppCaseSignature::message('heartbeat', $this->authorKey, $time, [$submission->case_id]);

        return $this->postJson(route('api.v1.app-cases.heartbeat', $token), [
            'au' => $this->authorKey,
            't' => $time,
            'sig' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($message, $this->secretKey)),
        ]);
    }

    private function velitas(bool $enabled): void
    {
        app(VelitaSettings::class)->fill([
            'enabled' => $enabled,
            'burnHours' => 48,
            'cooldownHours' => 24,
            'bumpHours' => 24,
        ])->save();
    }

    private function publishedToken(): string
    {
        $token = $this->submit()->json('token');
        $this->verify($token, $this->codeFor($token))->assertOk();
        resolve(ProcessLostDog::class)->execute(FormSubmission::query()->firstOrFail());

        return $token;
    }

    /**
     * The code in the last e-mail queued for this case.
     */
    private function codeFor(string $token): string
    {
        $submission = AppCaseSubmission::findByToken($token);
        $code = null;

        Mail::assertQueued(AppCaseVerificationCode::class, function (AppCaseVerificationCode $mail) use ($submission, &$code) {
            if ($mail->submission->is($submission)) {
                $code = $mail->code;
            }

            return true;
        });

        return (string) $code;
    }

    private function photo(string $name, int $variant = 0): File|UploadedFile
    {
        return UploadedFile::fake()->image($name, 400 + $variant, 300);
    }

    private function ulid(string $letter): string
    {
        return '01J'.str_repeat($letter, 23);
    }
}
