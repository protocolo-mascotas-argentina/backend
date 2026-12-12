<?php

namespace Tests\Feature\MobileApp;

use App\Enums\AppReportReason;
use App\Enums\SightingReview;
use App\Models\AppStaffKey;
use App\Models\QuickSightseeing;
use App\Models\User;
use App\Services\MobileApp\AppCaseSignature;
use App\Services\MobileApp\AppSightingReview;
use App\Services\MobileApp\AppSightingTrust;
use App\Settings\MobileAppSettings;
use App\Utils\Enums\SightseeingVisibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Sightings from a phone linked to a qualifying account go out at once,
 * credited to it; rejecting, hiding or deleting one sends the account back
 * through the review window for 30 days.
 */
#[CoversClass(AppSightingTrust::class)]
class AppAccountSightingTest extends TestCase
{
    use RefreshDatabase;

    private string $phoneSecret;

    private string $phoneKey;

    private string $accountSecret;

    private string $accountKey;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Queue::fake();
        Notification::fake();
        MobileAppSettings::fake(['acceptSightings' => true, 'reviewSightings' => true, 'sightingReviewHours' => 48, 'accountLink' => true]);
        foreach (['manage posts', 'delete form submissions', 'view form submissions'] as $permission) {
            Permission::findOrCreate($permission);
        }

        [$this->phoneSecret, $this->phoneKey] = $this->keypair();
        [$this->accountSecret, $this->accountKey] = $this->keypair();
        $this->user = User::factory()->create(['email_verified_at' => now()]);
        AppStaffKey::query()->create(['user_id' => $this->user->id, 'staff_key' => $this->accountKey, 'name' => 'Moto']);
    }

    public function test_a_linked_qualifying_account_skips_the_window_and_gets_the_credit(): void
    {
        $this->send('A')->assertCreated()->assertJson(['review' => 'trusted']);

        $sighting = QuickSightseeing::query()->sole();
        $this->assertSame(SightingReview::Trusted, $sighting->review_status);
        $this->assertSame(SightseeingVisibility::Auth, $sighting->visibility);
        $this->assertSame($this->user->id, $sighting->user_id);
        $this->assertSame($this->phoneKey, $sighting->app_author_key);
    }

    public function test_without_the_account_signature_it_waits_as_before(): void
    {
        $this->send('A', cosign: false)->assertCreated()->assertJson(['review' => 'pending']);

        $this->assertNull(QuickSightseeing::query()->sole()->user_id);
    }

    public function test_a_wrong_account_signature_is_refused(): void
    {
        [$otherSecret] = $this->keypair();

        $this->send('A', accountSecret: $otherSecret)->assertUnprocessable()->assertJsonValidationErrors('asig');
        $this->assertSame(0, QuickSightseeing::query()->count());
    }

    public function test_an_unlinked_key_or_an_unverified_account_waits(): void
    {
        $this->user->forceFill(['email_verified_at' => null])->save();
        $this->send('A')->assertCreated()->assertJson(['review' => 'pending']);
        $this->assertSame($this->user->id, QuickSightseeing::query()->sole()->user_id); // still credited when approved

        AppStaffKey::query()->update(['revoked_at' => now()]);
        $this->user->forceFill(['email_verified_at' => now()])->save();
        $this->send('B')->assertCreated()->assertJson(['review' => 'pending']);
        $this->assertNull(QuickSightseeing::query()->where('app_case_id', $this->ulid('B'))->sole()->user_id);
    }

    public function test_a_rejected_sighting_demotes_the_account_for_thirty_days(): void
    {
        $this->send('A')->assertCreated();
        $moderator = tap(User::factory()->create(['email_verified_at' => now()]))->givePermissionTo('manage posts');

        $this->assertTrue(app(AppSightingReview::class)->reject(QuickSightseeing::query()->sole(), $moderator, AppReportReason::Spam));

        $this->send('B')->assertCreated()->assertJson(['review' => 'pending']);

        $this->travel(AppSightingTrust::DEMOTION_DAYS + 1)->days();
        $this->send('C')->assertCreated()->assertJson(['review' => 'trusted']);
    }

    public function test_hiding_or_deleting_an_account_sighting_demotes_too(): void
    {
        $this->send('A')->assertCreated();
        $sighting = QuickSightseeing::query()->sole();
        $staff = tap(User::factory()->create(['email_verified_at' => now()]))->givePermissionTo(['manage posts', 'delete form submissions']);

        $this->actingAs($staff)->patch(route('admin.quick-sightings.visibility.update', $sighting->formSubmission), ['visibility' => 'X'])->assertRedirect();
        $this->assertSame(SightingReview::Rejected, $sighting->fresh()->review_status);
        $this->assertTrue(app(AppSightingTrust::class)->demoted($this->user));

        QuickSightseeing::query()->update(['review_status' => SightingReview::Trusted->value, 'reviewed_at' => null]);
        $this->assertFalse(app(AppSightingTrust::class)->demoted($this->user));

        $this->actingAs($staff)->delete(route('admin.quick-sightings.destroy', $sighting->formSubmission), ['reason' => 'falso'])->assertRedirect();
        $this->assertTrue(app(AppSightingTrust::class)->demoted($this->user));
    }

    public function test_staff_see_and_reject_it_from_the_admin_page(): void
    {
        $this->send('A')->assertCreated();
        $sighting = QuickSightseeing::query()->sole();
        $staff = tap(User::factory()->create(['email_verified_at' => now()]))->givePermissionTo(['manage posts', 'view form submissions']);

        $this->actingAs($staff)->get(route('admin.quick-sightings.show', $sighting->formSubmission))->assertOk()->assertSee('Con cuenta, sin revisión');
        $this->actingAs($staff)->get(route('admin.quick-sightings.index', ['status' => 'con-cuenta']))->assertOk()->assertSee(route('admin.quick-sightings.show', $sighting->formSubmission));
        $this->actingAs($staff)->post(route('admin.quick-sightings.review.reject', $sighting->formSubmission), ['reason' => 'scam'])->assertSessionHas('status');

        $this->assertSame(SightseeingVisibility::Admin, $sighting->fresh()->visibility);
    }

    public function test_the_phone_reads_where_its_own_sightings_stand(): void
    {
        $id = $this->send('A', cosign: false)->json('id');
        $time = now()->getTimestampMs();
        $sign = fn (string $secret, string $key) => $this->postJson(route('api.v1.app-sightings.status'), [
            'au' => $key, 't' => $time, 'ids' => [$id],
            'sig' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached(AppCaseSignature::message('sighting-status', $key, $time, [(string) $id]), $secret)),
        ]);

        $sign($this->phoneSecret, $this->phoneKey)->assertOk()->assertJson(['sightings' => [['id' => $id, 'review' => 'pending']]]);
        [$otherSecret, $otherKey] = $this->keypair();
        $sign($otherSecret, $otherKey)->assertOk()->assertJson(['sightings' => []]);
    }

    private function send(string $letter, bool $cosign = true, ?string $accountSecret = null): TestResponse
    {
        $case = (string) json_encode([
            'id' => $this->ulid($letter), 'kind' => 'S', 'sp' => 'D', 'sex' => 'F',
            'date' => now()->format('Y-m-d'), 'lat' => -34.921, 'lng' => -57.954, 'city' => 'La Plata',
        ]);
        $file = UploadedFile::fake()->image('foto1.jpg', 400, 300);
        $time = now()->getTimestampMs();
        $message = AppCaseSignature::message('sighting', $this->phoneKey, $time, [hash('sha256', $case), (string) hash_file('sha256', $file->getRealPath())]);

        return $this->post(route('api.v1.app-sightings.store'), array_filter([
            'au' => $this->phoneKey,
            't' => $time,
            'sig' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($message, $this->phoneSecret)),
            'ak' => $cosign ? $this->accountKey : null,
            'asig' => $cosign ? AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($message, $accountSecret ?? $this->accountSecret)) : null,
            'case' => $case,
            'photos' => [$file],
        ], fn ($v) => $v !== null), ['Accept' => 'application/json']);
    }

    private function ulid(string $letter): string
    {
        return '01J'.str_repeat($letter, 23);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function keypair(): array
    {
        $pair = sodium_crypto_sign_keypair();

        return [sodium_crypto_sign_secretkey($pair), AppCaseSignature::toBase64Url(sodium_crypto_sign_publickey($pair))];
    }
}
