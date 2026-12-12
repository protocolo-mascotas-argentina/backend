<?php

namespace Tests\Feature\MobileApp;

use App\Console\Commands\ApproveStaleAppSightings;
use App\Enums\AppReportReason;
use App\Enums\SightingReview;
use App\Http\Controllers\Admin\QuickSightseeingReviewController;
use App\Models\FormSubmission;
use App\Models\QuickSightseeing;
use App\Models\User;
use App\Services\MobileApp\AppCaseSignature;
use App\Services\MobileApp\AppSightingReview;
use App\Services\MobileApp\AppSightings;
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
 * Sightings from the phone app wait for a moderator before anyone but staff
 * sees them, and are approved by themselves when nobody looks in time.
 */
#[CoversClass(AppSightingReview::class)]
#[CoversClass(QuickSightseeingReviewController::class)]
#[CoversClass(ApproveStaleAppSightings::class)]
class AppSightingReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Queue::fake();
        Notification::fake();
        MobileAppSettings::fake(['acceptSightings' => true, 'reviewSightings' => true, 'sightingReviewHours' => 48]);

        foreach (['manage posts', 'system', 'view form submissions'] as $permission) {
            Permission::findOrCreate($permission);
        }
    }

    public function test_an_app_sighting_arrives_pending_and_hidden_from_users(): void
    {
        $this->sendSighting()->assertCreated()->assertJson(['status' => 'received', 'review' => 'pending']);

        $sighting = QuickSightseeing::query()->sole();
        $this->assertSame(SightingReview::Pending, $sighting->review_status);
        $this->assertSame(SightseeingVisibility::Admin, $sighting->visibility);

        $this->actingAs(User::factory()->create())->get(route('quick-sightseeings.show', $sighting))->assertForbidden();
        $this->get(route('quick-sightseeings.index'))->assertOk()->assertDontSee(route('quick-sightseeings.show', $sighting));
    }

    public function test_with_the_window_off_it_arrives_visible_as_before(): void
    {
        MobileAppSettings::fake(['acceptSightings' => true, 'reviewSightings' => false]);

        $this->sendSighting()->assertCreated()->assertJson(['review' => null]);

        $sighting = QuickSightseeing::query()->sole();
        $this->assertNull($sighting->review_status);
        $this->assertSame(SightseeingVisibility::Auth, $sighting->visibility);
    }

    public function test_a_moderator_approves_it_for_logged_in_users(): void
    {
        $sighting = $this->pending();
        $moderator = $this->moderator();

        $this->actingAs($moderator)
            ->post(route('admin.quick-sightings.review.approve', $sighting->formSubmission))
            ->assertRedirect(route('admin.quick-sightings.show', $sighting->formSubmission))
            ->assertSessionHas('status');

        $sighting->refresh();
        $this->assertSame(SightingReview::Approved, $sighting->review_status);
        $this->assertSame(SightseeingVisibility::Auth, $sighting->visibility);
        $this->assertSame($moderator->id, $sighting->reviewed_by);
        $this->assertNotNull($sighting->reviewed_at);
    }

    public function test_a_moderator_rejects_it_with_a_reason(): void
    {
        $sighting = $this->pending();

        $this->actingAs($this->moderator())
            ->post(route('admin.quick-sightings.review.reject', $sighting->formSubmission), ['reason' => 'spam'])
            ->assertRedirect();

        $sighting->refresh();
        $this->assertSame(SightingReview::Rejected, $sighting->review_status);
        $this->assertSame(SightseeingVisibility::Admin, $sighting->visibility);
        $this->assertSame('spam', $sighting->review_reason);
    }

    public function test_a_rejection_needs_a_known_reason(): void
    {
        $sighting = $this->pending();

        $this->actingAs($this->moderator())
            ->post(route('admin.quick-sightings.review.reject', $sighting->formSubmission), ['reason' => 'aburrido'])
            ->assertSessionHasErrors('reason');

        $this->assertTrue($sighting->fresh()->isPendingReview());
    }

    public function test_a_settled_sighting_is_not_settled_again(): void
    {
        $sighting = $this->pending();
        $this->assertTrue(app(AppSightingReview::class)->reject($sighting, $this->moderator(), AppReportReason::Scam));

        $this->actingAs($this->moderator())
            ->post(route('admin.quick-sightings.review.approve', $sighting->formSubmission))
            ->assertSessionHas('error');

        $this->assertSame(SightingReview::Rejected, $sighting->fresh()->review_status);
        $this->assertSame(SightseeingVisibility::Admin, $sighting->fresh()->visibility);
    }

    public function test_only_moderators_review(): void
    {
        $sighting = $this->pending();

        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->post(route('admin.quick-sightings.review.approve', $sighting->formSubmission))
            ->assertForbidden();

        $this->assertTrue($sighting->fresh()->isPendingReview());
    }

    public function test_sightings_outside_the_window_have_nothing_to_review(): void
    {
        $sighting = QuickSightseeing::factory()->create(['form_submission_id' => FormSubmission::factory()->create(['type' => 'QS'])->id]);

        $this->actingAs($this->moderator())
            ->post(route('admin.quick-sightings.review.approve', $sighting->formSubmission))
            ->assertNotFound();
    }

    public function test_showing_a_pending_sighting_beyond_staff_approves_it(): void
    {
        $sighting = $this->pending();

        $this->actingAs($this->moderator())
            ->patch(route('admin.quick-sightings.visibility.update', $sighting->formSubmission), ['visibility' => 'P'])
            ->assertRedirect();

        $sighting->refresh();
        $this->assertSame(SightingReview::Approved, $sighting->review_status);
        $this->assertSame(SightseeingVisibility::Public, $sighting->visibility);
    }

    public function test_a_pending_sighting_is_not_published_as_a_post(): void
    {
        $sighting = $this->pending();
        $sighting->forceFill(['huellar_details' => ['ok' => true]])->save();
        $admin = tap(User::factory()->create(['email_verified_at' => now()]))->givePermissionTo('system');

        $this->actingAs($admin)
            ->post(route('admin.quick-sightings.process', $sighting->formSubmission))
            ->assertSessionHas('error');

        Queue::assertNothingPushed();
    }

    public function test_pending_sightings_nobody_reviewed_are_approved_after_the_window(): void
    {
        $old = $this->pending(['created_at' => now()->subHours(49)]);
        $fresh = $this->pending(['created_at' => now()->subHours(47)]);

        $this->artisan('app:approve-stale-app-sightings')->assertSuccessful();

        $this->assertSame(SightingReview::Approved, $old->fresh()->review_status);
        $this->assertSame(SightseeingVisibility::Auth, $old->fresh()->visibility);
        $this->assertNull($old->fresh()->reviewed_by);
        $this->assertTrue($fresh->fresh()->isPendingReview());
    }

    public function test_zero_hours_never_approves_by_itself(): void
    {
        MobileAppSettings::fake(['sightingReviewHours' => 0]);
        $old = $this->pending(['created_at' => now()->subDays(10)]);

        $this->artisan('app:approve-stale-app-sightings')->assertSuccessful();

        $this->assertTrue($old->fresh()->isPendingReview());
    }

    public function test_staff_see_the_review_panel_and_filter(): void
    {
        $sighting = $this->pending();
        $moderator = tap($this->moderator())->givePermissionTo('view form submissions');

        $this->actingAs($moderator)->get(route('admin.quick-sightings.show', $sighting->formSubmission))
            ->assertOk()->assertSee('Revisión del avistaje de la app')->assertSee('Aprobar');
        $this->actingAs($moderator)->get(route('admin.quick-sightings.index', ['status' => 'por-revisar']))
            ->assertOk()->assertSee(route('admin.quick-sightings.show', $sighting->formSubmission));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function pending(array $attributes = []): QuickSightseeing
    {
        $sighting = QuickSightseeing::factory()->pendingReview()->create([
            'form_submission_id' => FormSubmission::factory()->create(['type' => 'QS', 'form_id' => AppSightings::FORM_ID])->id,
        ]);

        if (isset($attributes['created_at'])) {
            $sighting->forceFill(['created_at' => $attributes['created_at']])->saveQuietly();
        }

        return $sighting->fresh();
    }

    private function moderator(): User
    {
        return tap(User::factory()->create(['email_verified_at' => now()]))->givePermissionTo('manage posts');
    }

    private function sendSighting(): TestResponse
    {
        $pair = sodium_crypto_sign_keypair();
        $author = AppCaseSignature::toBase64Url(sodium_crypto_sign_publickey($pair));
        $case = json_encode([
            'id' => '01J'.str_repeat('A', 23), 'kind' => 'S', 'sp' => 'D', 'sex' => 'F',
            'date' => now()->format('Y-m-d'), 'lat' => -34.921, 'lng' => -57.954, 'city' => 'La Plata', 'state' => 'Buenos Aires',
        ]);
        $file = UploadedFile::fake()->image('foto1.jpg', 400, 300);
        $time = now()->getTimestampMs();
        $message = AppCaseSignature::message('sighting', $author, $time, [hash('sha256', (string) $case), hash_file('sha256', $file->getRealPath())]);

        return $this->post(route('api.v1.app-sightings.store'), [
            'au' => $author,
            't' => $time,
            'sig' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($message, sodium_crypto_sign_secretkey($pair))),
            'case' => $case,
            'photos' => [$file],
        ], ['Accept' => 'application/json']);
    }
}
