<?php

namespace Tests\Feature\MobileApp;

use App\Enums\SightingReview;
use App\Http\Controllers\API\V1\AppStaffReviewController;
use App\Models\AppStaffKey;
use App\Models\FormSubmission;
use App\Models\QuickSightseeing;
use App\Models\User;
use App\Services\MobileApp\AppCaseSignature;
use App\Services\MobileApp\AppSightings;
use App\Services\MobileApp\AppStaff;
use App\Services\MobileApp\AppStaffQueue;
use App\Settings\MobileAppSettings;
use App\Utils\Enums\SightseeingVisibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * A linked staff phone lists the app sightings waiting for review and
 * approves or rejects them, each request signed with its staff key.
 */
#[CoversClass(AppStaffReviewController::class)]
#[CoversClass(AppStaffQueue::class)]
class AppStaffReviewTest extends TestCase
{
    use RefreshDatabase;

    private string $secretKey;

    private string $staffKey;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        MobileAppSettings::fake(['accountLink' => true, 'reviewSightings' => true, 'sightingReviewHours' => 48]);
        Permission::findOrCreate(AppStaff::PERMISSION);

        $pair = sodium_crypto_sign_keypair();
        $this->secretKey = sodium_crypto_sign_secretkey($pair);
        $this->staffKey = AppCaseSignature::toBase64Url(sodium_crypto_sign_publickey($pair));
        $this->staff = tap(User::factory()->create(['email_verified_at' => now()]))->givePermissionTo(AppStaff::PERMISSION);
        AppStaffKey::query()->create(['user_id' => $this->staff->id, 'staff_key' => $this->staffKey, 'name' => 'Moto']);
    }

    public function test_the_queue_lists_pending_app_sightings_oldest_first_as_the_app_reads_them(): void
    {
        $newer = $this->pending(['pet_species' => 'CAT', 'pet_gender' => 'M', 'pet_size' => 2], now()->subHour());
        $older = $this->pending(['pet_species' => 'DOG', 'pet_gender' => 'F', 'pet_coat_colors' => ['#8B4513'], 'location_city' => 'La Plata'], now()->subHours(10));
        QuickSightseeing::factory()->create(['form_submission_id' => FormSubmission::factory()->create(['type' => 'QS'])->id]);

        $folder = public_path('storage/uploads/'.$older->formSubmission->event_id);
        File::ensureDirectoryExists($folder);
        File::put($folder.'/photo_1_1.jpg', 'x');

        try {
            $response = $this->queue()->assertOk()->assertJson(['page' => 1, 'more' => false, 'total' => 2]);
        } finally {
            File::deleteDirectory($folder);
        }

        $this->assertSame([$older->id, $newer->id], array_column($response->json('items'), 'id'));
        $first = $response->json('items.0');
        $this->assertSame(['sp' => 'D', 'sex' => 'F', 'colors' => ['#8B4513'], 'city' => 'La Plata'], array_intersect_key($first['case'], array_flip(['sp', 'sex', 'colors', 'city'])));
        $this->assertStringEndsWith('/photo_1_1.jpg', $first['photos'][0]);
        $this->assertSame($older->created_at->addHours(48)->toIso8601String(), $first['auto_at']);
        $this->assertSame('C', $response->json('items.1.case.sp'));
    }

    public function test_a_staff_phone_approves_and_rejects(): void
    {
        $a = $this->pending();
        $b = $this->pending();

        $this->act($a->id, 'approve')->assertOk()->assertJson(['status' => 'approved']);
        $this->act($b->id, 'reject', 'spam')->assertOk()->assertJson(['status' => 'rejected']);

        $this->assertSame(SightseeingVisibility::Auth, $a->fresh()->visibility);
        $this->assertSame($this->staff->id, $a->fresh()->reviewed_by);
        $this->assertSame('spam', $b->fresh()->review_reason);
        $this->assertSame(0, $this->queue()->json('total'));
    }

    public function test_a_sighting_settled_first_by_someone_else_answers_who(): void
    {
        $sighting = $this->pending();
        $this->act($sighting->id, 'reject', 'scam')->assertOk();

        $this->act($sighting->id, 'approve')->assertStatus(409)->assertJson(['status' => 'rejected', 'by' => $this->staff->name]);
        $this->assertSame(SightingReview::Rejected, $sighting->fresh()->review_status);
    }

    public function test_a_rejection_needs_a_reason_and_the_signature_covers_it(): void
    {
        $sighting = $this->pending();

        $this->act($sighting->id, 'reject')->assertUnprocessable()->assertJsonValidationErrors('reason');

        $time = now()->getTimestampMs();
        $message = AppCaseSignature::message('staff-act', $this->staffKey, $time, [(string) $sighting->id, 'reject', 'spam']);
        $this->postJson(route('api.v1.app-staff.sightings.review'), [
            'au' => $this->staffKey, 't' => $time, 'id' => $sighting->id, 'verdict' => 'reject', 'reason' => 'scam',
            'sig' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($message, $this->secretKey)),
        ])->assertUnprocessable();

        $this->assertTrue($sighting->fresh()->isPendingReview());
    }

    public function test_losing_staff_or_the_switch_stops_the_phone(): void
    {
        $sighting = $this->pending();

        MobileAppSettings::fake(['accountLink' => false]);
        $this->queue()->assertStatus(503);

        MobileAppSettings::fake(['accountLink' => true]);
        $this->staff->revokePermissionTo(AppStaff::PERMISSION);
        $this->act($sighting->id, 'approve')->assertForbidden();
        $this->assertTrue($sighting->fresh()->isPendingReview());
    }

    public function test_sightings_outside_the_window_are_not_found(): void
    {
        $other = QuickSightseeing::factory()->create(['form_submission_id' => FormSubmission::factory()->create(['type' => 'QS'])->id]);

        $this->act($other->id, 'approve')->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function pending(array $payload = [], ?\DateTimeInterface $at = null): QuickSightseeing
    {
        $sighting = QuickSightseeing::factory()->pendingReview()->create([
            'form_submission_id' => FormSubmission::factory()->create([
                'type' => 'QS',
                'form_id' => AppSightings::FORM_ID,
                'payload' => json_encode(['source' => 'mm-mobile', ...$payload]),
            ])->id,
        ]);

        if ($at !== null) {
            $sighting->forceFill(['created_at' => $at])->saveQuietly();
        }

        return $sighting->fresh();
    }

    private function queue(int $page = 1): TestResponse
    {
        $time = now()->getTimestampMs() + random_int(0, 999);
        $message = AppCaseSignature::message('staff-queue', $this->staffKey, $time, [(string) $page]);

        return $this->postJson(route('api.v1.app-staff.sightings.queue'), [
            'au' => $this->staffKey, 't' => $time, 'page' => $page,
            'sig' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($message, $this->secretKey)),
        ]);
    }

    private function act(int $id, string $verdict, ?string $reason = null): TestResponse
    {
        $time = now()->getTimestampMs() + random_int(0, 999);
        $message = AppCaseSignature::message('staff-act', $this->staffKey, $time, [(string) $id, $verdict, $verdict === 'reject' ? (string) $reason : '']);

        return $this->postJson(route('api.v1.app-staff.sightings.review'), array_filter([
            'au' => $this->staffKey, 't' => $time, 'id' => $id, 'verdict' => $verdict, 'reason' => $reason,
            'sig' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($message, $this->secretKey)),
        ], fn ($v) => $v !== null));
    }
}
