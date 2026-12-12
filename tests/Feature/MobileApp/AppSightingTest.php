<?php

namespace Tests\Feature\MobileApp;

use App\Enums\PetPostKind;
use App\Http\Controllers\API\V1\AppSightingController;
use App\Http\Requests\MobileApp\StoreAppSightingRequest;
use App\Models\FormSubmission;
use App\Models\PetPostTombstone;
use App\Models\QuickSightseeing;
use App\Services\MobileApp\AppCaseSignature;
use App\Services\MobileApp\AppSightings;
use App\Settings\MobileAppSettings;
use App\Utils\Enums\SightseeingVisibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * A seen case sent from the phone app becomes a quick sighting for staff to
 * review, once per phone case, with nothing about who sent it.
 */
#[CoversClass(AppSightingController::class)]
#[CoversClass(AppSightings::class)]
#[CoversClass(StoreAppSightingRequest::class)]
class AppSightingTest extends TestCase
{
    use RefreshDatabase;

    private string $secretKey;

    private string $authorKey;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Queue::fake();
        Notification::fake();
        MobileAppSettings::fake(['acceptSubmissions' => false, 'relayKnocks' => false, 'acceptSightings' => true, 'reviewSightings' => false]);

        $pair = sodium_crypto_sign_keypair();
        $this->secretKey = sodium_crypto_sign_secretkey($pair);
        $this->authorKey = AppCaseSignature::toBase64Url(sodium_crypto_sign_publickey($pair));
    }

    public function test_the_app_reads_whether_sightings_are_taken(): void
    {
        $this->getJson(route('api.v1.app-cases.config'))->assertOk()->assertJson(['sightings' => true]);
    }

    public function test_a_seen_case_becomes_a_quick_sighting_for_staff(): void
    {
        $response = $this->send()->assertCreated()->assertJson(['status' => 'received']);

        $sighting = QuickSightseeing::query()->sole();
        $this->assertSame($response->json('id'), $sighting->id);
        $this->assertSame($this->authorKey, $sighting->app_author_key);
        $this->assertSame($this->ulid('A'), $sighting->app_case_id);
        $this->assertSame('DOG', $sighting->species);
        $this->assertSame('F', $sighting->gender);
        $this->assertSame('Suelta en la plaza, con collar rojo.', $sighting->description);
        $this->assertSame('-34.92100000', (string) $sighting->gps_latitude);
        $this->assertSame('Plaza Moreno, La Plata, Buenos Aires', $sighting->manual_location);
        $this->assertSame(SightseeingVisibility::Auth, $sighting->visibility);
        $this->assertNull($sighting->user_id);
        $this->assertSame(now()->subDay()->format('Y-m-d'), $sighting->seen_at->format('Y-m-d'));

        $form = FormSubmission::query()->sole();
        $this->assertSame('QS', $form->type);
        $this->assertSame(AppSightings::FORM_ID, $form->form_id);
        $this->assertSame(32, strlen($form->event_id));
        $payload = json_decode($form->payload, true);
        $this->assertSame('mm-mobile', $payload['source']);
        $this->assertSame(['#8B4513'], $payload['pet_coat_colors']);
        $this->assertSame('#FF0000', $payload['collar_color']);

        $files = Storage::disk('public')->files('uploads/'.$form->event_id);
        $this->assertCount(2, $files);
        $this->assertSame("\xFF\xD8", substr((string) Storage::disk('public')->get($files[0]), 0, 2));
    }

    public function test_the_same_case_sent_again_is_kept_once(): void
    {
        $id = $this->send()->assertCreated()->json('id');

        $this->send()->assertOk()->assertJson(['id' => $id, 'status' => 'received']);

        $this->assertSame(1, QuickSightseeing::query()->count());
        $this->assertSame(1, FormSubmission::query()->count());
    }

    public function test_sightings_are_refused_while_the_switch_is_off(): void
    {
        MobileAppSettings::fake(['acceptSubmissions' => false, 'relayKnocks' => false, 'acceptSightings' => false]);

        $this->send()->assertUnprocessable()->assertJsonValidationErrors('case');
        $this->assertSame(0, QuickSightseeing::query()->count());
    }

    public function test_a_sighting_needs_a_photo_and_a_place(): void
    {
        $this->send(photos: 0)->assertUnprocessable()->assertJsonValidationErrors('photos');
        $this->send(['lat' => null, 'lng' => null, 'city' => null])->assertUnprocessable()->assertJsonValidationErrors('case_data.city');

        // A locality alone is enough.
        $this->send(['lat' => null, 'lng' => null])->assertCreated();
    }

    public function test_only_seen_cases_are_taken(): void
    {
        $this->send(['kind' => 'L'])->assertUnprocessable()->assertJsonValidationErrors('case_data.kind');
    }

    public function test_a_wrong_or_stale_signature_is_refused(): void
    {
        $other = sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair());

        $this->send(secretKey: $other)->assertUnprocessable()->assertJsonValidationErrors('sig');
        $this->send(time: now()->subHour()->getTimestampMs())->assertUnprocessable()->assertJsonValidationErrors('sig');
        $this->assertSame(0, QuickSightseeing::query()->count());
    }

    public function test_one_phone_cannot_flood_the_queue(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class); // the daily cap, not the per-minute one

        for ($i = 0; $i < AppSightings::DAILY_PER_KEY; $i++) {
            $this->send(['id' => '01J'.str_pad((string) $i, 23, 'A', STR_PAD_LEFT)])->assertCreated();
        }

        $this->send(['id' => $this->ulid('B')])->assertUnprocessable()->assertJsonValidationErrors('case');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public function test_a_case_whose_sighting_was_archived_answers_archived_and_is_not_kept_again(): void
    {
        $id = $this->send()->assertCreated()->json('id');
        $this->archive(QuickSightseeing::query()->sole());

        $this->send()->assertOk()->assertExactJson(['id' => $id, 'status' => 'archived', 'review' => null]);
        $this->assertSame(0, QuickSightseeing::query()->count());
    }

    public function test_the_status_of_an_archived_sighting_reads_archived_for_its_own_key_only(): void
    {
        $id = $this->send()->json('id');
        $this->archive(QuickSightseeing::query()->sole());
        $time = now()->getTimestampMs();

        $this->postJson(route('api.v1.app-sightings.status'), [
            'au' => $this->authorKey, 't' => $time, 'ids' => [$id],
            'sig' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached(AppCaseSignature::message('sighting-status', $this->authorKey, $time, [(string) $id]), $this->secretKey)),
        ])->assertOk()->assertExactJson(['sightings' => [['id' => $id, 'status' => 'archived', 'review' => null]]]);

        $this->assertSame([], app(AppSightings::class)->statuses(str_repeat('x', 43), [$id]));
    }

    /**
     * Stands in for the pruner: the sighting is gone, its tombstone remains.
     */
    private function archive(QuickSightseeing $sighting): void
    {
        PetPostTombstone::query()->create([
            'kind' => PetPostKind::Seen,
            'post_id' => 999999,
            'quick_sightseeing_id' => $sighting->id,
            'app_author_key' => $sighting->app_author_key,
            'app_case_id' => $sighting->app_case_id,
            'pruned_at' => now(),
        ]);

        $sighting->delete();
    }

    private function send(array $overrides = [], int $photos = 2, ?string $secretKey = null, ?int $time = null): TestResponse
    {
        $case = json_encode(array_merge([
            'id' => $this->ulid('A'),
            'kind' => 'S',
            'sp' => 'D',
            'sex' => 'F',
            'size' => 3,
            'colors' => ['#8B4513'],
            'desc' => 'Suelta en la plaza, con collar rojo.',
            'date' => now()->subDay()->format('Y-m-d'),
            'state' => 'Buenos Aires',
            'city' => 'La Plata',
            'zone' => 'Plaza Moreno',
            'lat' => -34.921,
            'lng' => -57.954,
            'collar' => 'Y',
            'collarHex' => '#FF0000',
        ], $overrides));

        $files = [];
        for ($i = 0; $i < $photos; $i++) {
            $files[] = UploadedFile::fake()->image('foto'.($i + 1).'.jpg', 400 + $i, 300);
        }

        $time ??= now()->getTimestampMs();
        $message = AppCaseSignature::message('sighting', $this->authorKey, $time, [
            hash('sha256', (string) $case),
            implode(',', array_map(fn (UploadedFile $f) => hash_file('sha256', $f->getRealPath()), $files)),
        ]);

        return $this->post(route('api.v1.app-sightings.store'), [
            'au' => $this->authorKey,
            't' => $time,
            'sig' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($message, $secretKey ?? $this->secretKey)),
            'case' => $case,
            'photos' => $files,
        ], ['Accept' => 'application/json']);
    }

    private function ulid(string $letter): string
    {
        return '01J'.str_repeat($letter, 23);
    }
}
