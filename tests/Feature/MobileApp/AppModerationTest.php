<?php

namespace Tests\Feature\MobileApp;

use App\Http\Controllers\Admin\AppReportsController;
use App\Http\Controllers\API\V1\AppModerationController;
use App\Http\Requests\MobileApp\StoreAppReportRequest;
use App\Models\AppModerationReport;
use App\Models\AppModerationTombstone;
use App\Models\User;
use App\Services\MobileApp\AppCaseSignature;
use App\Services\MobileApp\AppModeration;
use App\Services\MobileApp\AppModerationKey;
use App\Settings\MobileAppSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Phones report cases they received; staff remove a case, a photo or a key
 * from every phone with a tombstone signed by the operational key, under a
 * certificate from the root key compiled into the app.
 */
#[CoversClass(AppModerationController::class)]
#[CoversClass(AppReportsController::class)]
#[CoversClass(AppModeration::class)]
#[CoversClass(AppModerationKey::class)]
#[CoversClass(StoreAppReportRequest::class)]
class AppModerationTest extends TestCase
{
    use RefreshDatabase;

    private string $reporterSecret;

    private string $reporterKey;

    private string $authorKey;

    private string $rootPublic;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(AppModeration::DISK);
        MobileAppSettings::fake(['acceptSubmissions' => false, 'relayKnocks' => false, 'acceptSightings' => true, 'acceptReports' => true]);
        Permission::create(['name' => 'moderate app content']);

        $pair = sodium_crypto_sign_keypair();
        $this->reporterSecret = sodium_crypto_sign_secretkey($pair);
        $this->reporterKey = AppCaseSignature::toBase64Url(sodium_crypto_sign_publickey($pair));
        $this->authorKey = AppCaseSignature::toBase64Url(sodium_crypto_sign_publickey(sodium_crypto_sign_keypair()));

        // Root (offline in real life) certifies an operational key for a year.
        $root = sodium_crypto_sign_keypair();
        $this->rootPublic = sodium_crypto_sign_publickey($root);
        $op = AppModerationKey::generate();
        $from = now()->subDay()->getTimestampMs();
        $until = now()->addYear()->getTimestampMs();
        $certSig = AppCaseSignature::toBase64Url(sodium_crypto_sign_detached(AppModerationKey::certMessage($op['public'], $from, $until), sodium_crypto_sign_secretkey($root)));
        config(['services.mobile_app.moderation_key' => $op['seed'], 'services.mobile_app.moderation_cert' => "$from.$until.$certSig"]);
    }

    public function test_the_app_reads_whether_reports_are_taken(): void
    {
        $this->getJson(route('api.v1.app-cases.config'))->assertOk()->assertJson(['reports' => true]);
    }

    public function test_a_report_keeps_the_case_and_its_photo_digests_once_per_reporter(): void
    {
        $this->report()->assertCreated()->assertJson(['status' => 'received']);
        $report = AppModerationReport::query()->sole();
        $this->assertSame($this->ulid('A'), $report->case_id);
        $this->assertSame($this->authorKey, $report->author_key);
        $this->assertSame('Toby', $report->document['name']);
        $this->assertCount(2, $report->photos);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $report->photos[0]['digest']);
        Storage::disk(AppModeration::DISK)->assertExists($report->photos[0]['path']);

        $this->report()->assertOk();
        $this->assertSame(1, AppModerationReport::query()->count());
    }

    public function test_reports_are_refused_when_switched_off_badly_signed_or_about_my_own_case(): void
    {
        MobileAppSettings::fake(['acceptSubmissions' => false, 'relayKnocks' => false, 'acceptSightings' => true, 'acceptReports' => false]);
        $this->report()->assertUnprocessable()->assertJsonValidationErrors('case');

        MobileAppSettings::fake(['acceptSubmissions' => false, 'relayKnocks' => false, 'acceptSightings' => true, 'acceptReports' => true]);
        $this->report(secret: sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair()))->assertUnprocessable()->assertJsonValidationErrors('sig');
        $this->report(['au' => $this->reporterKey])->assertUnprocessable()->assertJsonValidationErrors('case_data.au');
        $this->assertSame(0, AppModerationReport::query()->count());
    }

    public function test_one_key_sends_at_most_ten_reports_a_day(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class); // the per-minute route limit is not what this checks
        foreach (str_split(substr('ABCDEFGHJKMNPQRSTVWXY', 0, AppModeration::DAILY_PER_KEY)) as $letter) {
            $this->report(['id' => $this->ulid($letter)], photos: 0)->assertCreated();
        }
        $this->report(['id' => $this->ulid('Z')], photos: 0)->assertUnprocessable()->assertJsonValidationErrors('case');
    }

    public function test_removing_a_case_issues_a_tombstone_phones_can_verify_and_closes_its_reports(): void
    {
        $this->report()->assertCreated();
        $report = AppModerationReport::query()->sole();

        $this->actingAs($this->moderator())->post(route('admin.app-reports.remove', $report), ['kind' => 'c'])->assertRedirect(route('admin.app-reports.index'));

        $wire = $this->getJson(route('api.v1.app-moderation.tombstones'))->assertOk()->json();
        $this->assertCount(1, $wire['tombstones']);
        $t = $wire['tombstones'][0];
        $this->assertSame(['c', $this->ulid('A'), $this->authorKey, 'inappropriate'], [$t['kind'], $t['target'], $t['au'], $t['reason']]);

        // What a phone checks: the root signed the certificate, the certified key signed the tombstone.
        $op = AppCaseSignature::fromBase64Url($t['op']);
        $this->assertTrue(sodium_crypto_sign_verify_detached(AppCaseSignature::fromBase64Url($t['cert']['sig']), AppModerationKey::certMessage($t['op'], $t['cert']['from'], $t['cert']['until']), $this->rootPublic));
        $this->assertTrue(sodium_crypto_sign_verify_detached(AppCaseSignature::fromBase64Url($t['sig']), AppModerationKey::tombstoneMessage($t['kind'], $t['target'], $t['au'], $t['reason'], $t['t'], $t['until'], $t['op']), $op));
        $this->assertGreaterThan(now()->addDays(364)->getTimestampMs(), $t['until']);

        $this->assertSame('removed-c', $report->fresh()->resolution);
        $this->assertSame([], $this->getJson(route('api.v1.app-moderation.tombstones', ['since' => $wire['next']]))->json('tombstones'));
    }

    public function test_a_photo_removal_targets_only_a_photo_of_that_report(): void
    {
        $this->report()->assertCreated();
        $report = AppModerationReport::query()->sole();

        $this->actingAs($this->moderator())->post(route('admin.app-reports.remove', $report), ['kind' => 'p', 'digest' => str_repeat('a', 32)])->assertStatus(422);
        $this->actingAs($this->moderator())->post(route('admin.app-reports.remove', $report), ['kind' => 'p', 'digest' => $report->photos[1]['digest']])->assertRedirect();
        $this->assertSame($report->photos[1]['digest'], AppModerationTombstone::query()->sole()->target);
    }

    public function test_nothing_is_removed_without_a_usable_key(): void
    {
        config(['services.mobile_app.moderation_cert' => null]);
        $this->report()->assertCreated();
        $report = AppModerationReport::query()->sole();

        $this->actingAs($this->moderator())->post(route('admin.app-reports.remove', $report), ['kind' => 'a'])->assertSessionHas('error');
        $this->assertSame(0, AppModerationTombstone::query()->count());
        $this->assertNull($report->fresh()->resolved_at);
    }

    public function test_only_moderators_see_reports(): void
    {
        $this->report()->assertCreated();
        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))->get(route('admin.app-reports.index'))->assertForbidden();
        $this->actingAs($this->moderator())->get(route('admin.app-reports.index'))->assertOk()->assertSee('Contenido inapropiado');
        $this->actingAs($this->moderator())->get(route('admin.app-reports.show', AppModerationReport::query()->sole()))->assertOk()->assertSee('Toby');
    }

    public function test_reviewed_reports_lose_their_content_after_thirty_days(): void
    {
        $this->report()->assertCreated();
        $report = AppModerationReport::query()->sole();
        $path = $report->photos[0]['path'];
        $this->actingAs($this->moderator())->post(route('admin.app-reports.dismiss', $report))->assertRedirect();

        $this->travel(31)->days();
        $this->artisan('app:purge-app-reports')->assertSuccessful();

        $report->refresh();
        $this->assertNull($report->document);
        $this->assertNotNull($report->purged_at);
        Storage::disk(AppModeration::DISK)->assertMissing($path);
    }

    /**
     * @param  array<string, mixed>  $overrides  fields of the case document
     */
    private function report(array $overrides = [], int $photos = 2, ?string $secret = null): TestResponse
    {
        $case = json_encode(array_merge([
            'id' => $this->ulid('A'), 'au' => $this->authorKey, 'v' => 3, 'kind' => 'L', 'sp' => 'D', 'name' => 'Toby',
            'desc' => 'Texto ofensivo', 'contact' => 'IG @alguien',
        ], $overrides));
        $files = [];
        for ($i = 0; $i < $photos; $i++) {
            $files[] = UploadedFile::fake()->image('foto'.($i + 1).'.jpg', 120 + $i, 90);
        }
        $time = now()->getTimestampMs();
        $note = 'Muestra algo horrible';
        $message = AppCaseSignature::message('report', $this->reporterKey, $time, [
            hash('sha256', (string) $case),
            implode(',', array_map(fn (UploadedFile $f) => hash_file('sha256', $f->getRealPath()), $files)),
            'inappropriate',
            hash('sha256', $note),
        ]);

        return $this->post(route('api.v1.app-moderation.reports.store'), [
            'au' => $this->reporterKey,
            't' => $time,
            'sig' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($message, $secret ?? $this->reporterSecret)),
            'reason' => 'inappropriate',
            'note' => $note,
            'case' => $case,
            'photos' => $files,
        ], ['Accept' => 'application/json']);
    }

    private function moderator(): User
    {
        return tap(User::factory()->create(['email_verified_at' => now()]))->givePermissionTo('moderate app content');
    }

    private function ulid(string $letter): string
    {
        return '01JF'.str_repeat($letter, 22);
    }
}
