<?php

namespace Tests\Feature\MobileApp;

use App\Http\Controllers\API\V1\AppSpreadController;
use App\Models\AppCarryReceipt;
use App\Models\AppCaseSubmission;
use App\Models\AppMeetingReceipt;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\PostNetworkBump;
use App\Models\PostVelita;
use App\Services\MobileApp\AppCaseSignature;
use App\Services\MobileApp\CarryReceipts;
use App\Services\Velitas\Velitas;
use App\Settings\MobileAppSettings;
use App\Settings\VelitaSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * Phones passing a case with a post here hand to hand light network velitas:
 * each carrier that qualifies once per post, and enough of them move the post
 * up the wall apart from the family's bumps (mm-mobile docs/spread.md).
 */
#[CoversClass(AppSpreadController::class)]
#[CoversClass(CarryReceipts::class)]
#[CoversClass(Velitas::class)]
class CarryReceiptsTest extends TestCase
{
    use RefreshDatabase;

    /** Signed by mm-mobile itself (cbor-x + WebCrypto): a carry receipt and a meeting receipt about its receiver. */
    private const array APP_FIXTURE = [
        'giver' => 'sNCb1Y4SjvgklePOh1twN9cmfOYl_B6jusuVy2T7gc8',
        'receiver' => 'amhrU2TSYomLL6R-FhDds4Z93su37xy6BdsNXLR2LYA',
        'witness' => 'LlZl5SzaveUFd7Iq4BjvDFKG6Vkj_am9mJBajh-y0Q4',
        'carry' => [
            't' => 'h2FjAXgaMDFLQlhRM003WjhZNlc1VjRUM1MyUjFRMFAZyCJ4K3NOQ2IxWTRTanZna2xlUE9oMXR3TjljbWZPWWxfQjZqdXN1VnkyVDdnYzh4K2FtaHJVMlRTWW9tTEw2Ui1GaERkczRaOTNzdTM3eHk2QmRzTlhMUjJMWUFoMjAyNi1XNTA',
            'g' => 'BFd9duEJ77IbRogAGEGQ-DMofGLvO2xKBtKSwOiwPC_xSJPNBOs_xPDoqNz6cAMxVwseRWgxQZoM2B0GZB11BQ',
            'r' => 'HohMkb3WOKDrNpGdnCPxx9nvUUfwaS9-Kya8I0_zo5z2tanc-2kAckZ0a2EpCZIV65kVusCyJhedQp9Y2yxwDA',
        ],
        'meeting' => [
            't' => 'hWFtAXgrTGxabDVTemF2ZVVGZDdJcTRCanZERktHNlZral9hbTltSkJhamgteTBRNHgrYW1oclUyVFNZb21MTDZSLUZoRGRzNFo5M3N1Mzd4eTZCZHNOWExSMkxZQWgyMDI2LVc1MA',
            's' => 'LkFx3Vys5dga00wvcSlOl9ePWtdWl3Nte2y6LnfSMaPUG55wCqJ_FtEAI1E-uJCDM4OyegtcwdH7H4ubv2hlCg',
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        Carbon::setTestNow(Carbon::parse('2026-12-10 12:00:00')); // Thursday of 2026-W50

        MobileAppSettings::fake(['acceptSubmissions' => false, 'relayKnocks' => false, 'acceptSightings' => true, 'acceptReports' => true, 'acceptCarries' => true]);
        app(VelitaSettings::class)->fill([
            'enabled' => true, 'burnHours' => 48, 'cooldownHours' => 24, 'bumpHours' => 24,
            'networkEnabled' => true, 'networkThreshold' => 2, 'networkBumpHours' => 24, 'networkBurnHours' => 168,
        ])->save();
    }

    public function test_receipts_written_by_the_app_check_byte_for_byte(): void
    {
        $carries = app(CarryReceipts::class);
        $f = self::APP_FIXTURE;

        $this->assertSame(
            ['case_id' => '01KBXQ3M7Z8Y6W5V4T3S2R1Q0P', 'pet_id' => 51234, 'giver_key' => $f['giver'], 'receiver_key' => $f['receiver'], 'week' => '2026-W50'],
            $carries->parseCarry((string) AppCaseSignature::fromBase64Url($f['carry']['t']), (string) AppCaseSignature::fromBase64Url($f['carry']['g']), (string) AppCaseSignature::fromBase64Url($f['carry']['r'])),
        );
        $this->assertSame(
            ['signer_key' => $f['witness'], 'subject_key' => $f['receiver'], 'week' => '2026-W50'],
            $carries->parseMeeting((string) AppCaseSignature::fromBase64Url($f['meeting']['t']), (string) AppCaseSignature::fromBase64Url($f['meeting']['s'])),
        );
        // The halves swapped: neither key signed for the other's role.
        $this->assertNull($carries->parseCarry((string) AppCaseSignature::fromBase64Url($f['carry']['t']), (string) AppCaseSignature::fromBase64Url($f['carry']['r']), (string) AppCaseSignature::fromBase64Url($f['carry']['g'])));
        $this->assertSame('2026-W50', CarryReceipts::weekOf(now()));
        $this->assertSame('2026-W53', CarryReceipts::weekOf(Carbon::parse('2027-01-01'))); // a Friday: still the ISO year before, as the phones write it
    }

    public function test_qualified_carriers_light_network_velitas_and_enough_of_them_bump_once_per_window(): void
    {
        [$post, $case, $author] = $this->published();
        $before = $post->bumped_at;
        $giver = $this->phone();
        $witness = $this->phone();

        $r1 = $this->phone();
        $this->send([$this->meeting($witness, $r1)], [$this->carry($case, $post->petable_id, $giver, $r1)])
            ->assertOk()->assertJson(['rejected' => 0, 'lit' => 1]);
        $this->assertSame(1, app(Velitas::class)->networkLit($post));
        $this->assertEquals($before, $post->fresh()->bumped_at); // one is not enough

        $r2 = $this->phone();
        $this->send([$this->meeting($witness, $r2)], [$this->carry($case, $post->petable_id, $r1, $r2)])->assertJson(['lit' => 1]);
        $this->assertTrue($post->fresh()->bumped_at->isSameSecond(now()));
        $this->assertNotNull(PostNetworkBump::query()->first());

        // Two more inside the window: lit, but no second bump until it passes.
        Carbon::setTestNow(now()->addHours(2));
        foreach ([$this->phone(), $this->phone()] as $r) {
            $this->send([$this->meeting($witness, $r)], [$this->carry($case, $post->petable_id, $giver, $r)])->assertJson(['lit' => 1]);
        }
        $this->assertTrue($post->fresh()->bumped_at->isSameSecond(now()->subHours(2)));

        // The network never renews nor touches the family's signs of life.
        $this->assertEquals($post->expires_at, $post->fresh()->expires_at);
        $this->assertSame(4, app(Velitas::class)->networkLit($post));
        $this->assertSame(0, PostVelita::query()->count());
        $this->assertNotSame($author[0], $giver[0]);
    }

    public function test_a_receiver_counts_only_once_someone_else_met_it(): void
    {
        [$post, $case, $author] = $this->published();
        $giver = $this->phone();
        $r = $this->phone();

        // Met only by the giver and the author: waits.
        $this->send([$this->meeting($giver, $r), $this->meeting($author, $r)], [$this->carry($case, $post->petable_id, $giver, $r)])
            ->assertJson(['lit' => 0, 'done' => [$this->carry($case, $post->petable_id, $giver, $r)['r']]]);
        $this->assertSame(1, AppCarryReceipt::query()->count());
        $this->assertSame(2, AppMeetingReceipt::query()->count());

        // A third key signs later, with no carry in the request: the waiting one lights.
        $this->send([$this->meeting($this->phone(), $r)], [])->assertJson(['lit' => 1]);
        $this->assertNotNull(AppCarryReceipt::query()->sole()->lit_at);

        // The same receiver again, from another giver: counted once per post, ever.
        $this->send([], [$this->carry($case, $post->petable_id, $this->phone(), $r)])->assertJson(['lit' => 0, 'rejected' => 0]);
        $this->assertSame(1, AppCarryReceipt::query()->count());
    }

    public function test_a_key_the_site_vouches_for_counts_without_meetings(): void
    {
        [$post, $case] = $this->published();
        $r = $this->phone();
        AppCaseSubmission::factory()->verified()->create(['author_key' => $r[0]]);

        $this->send([], [$this->carry($case, $post->petable_id, $this->phone(), $r)])->assertJson(['lit' => 1]);
    }

    public function test_an_imported_post_counts_when_the_case_names_its_own_pet(): void
    {
        $post = $this->lostPost();
        $r = $this->phone();
        $witness = $this->phone();

        $this->send([$this->meeting($witness, $r)], [$this->carry('mm:'.$post->petable_id, $post->petable_id, $this->phone(), $r)])->assertJson(['lit' => 1, 'rejected' => 0]);
        $this->send([], [$this->carry('mm:999999', $post->petable_id, $this->phone(), $this->phone())])->assertJson(['rejected' => 1]);
    }

    public function test_a_phone_case_must_be_the_post_it_names(): void
    {
        [$post, $case] = $this->published();
        $other = $this->lostPost();

        $this->send([], [$this->carry($case, $other->petable_id, $this->phone(), $this->phone())])->assertJson(['rejected' => 1]);
        $this->send([], [$this->carry((string) Str::ulid(), $post->petable_id, $this->phone(), $this->phone())])->assertJson(['rejected' => 1]);
        $this->assertSame(0, AppCarryReceipt::query()->count());
    }

    public function test_forged_stale_and_author_receipts_are_refused(): void
    {
        [$post, $case, $author] = $this->published();
        $giver = $this->phone();
        $r = $this->phone();

        $forged = $this->carry($case, $post->petable_id, $giver, $r);
        $forged['g'] = $forged['r']; // the receiver signing both halves
        $this->send([], [$forged])->assertJson(['rejected' => 1]);

        $this->send([], [$this->carry($case, $post->petable_id, $giver, $r, '2025-W01')])->assertJson(['rejected' => 1]);
        $this->send([], [$this->carry($case, $post->petable_id, $giver, $author)])->assertJson(['rejected' => 1]); // the author never receives its own case
        $this->assertSame(0, AppCarryReceipt::query()->count());
    }

    public function test_switches(): void
    {
        [$post, $case] = $this->published();
        $this->getJson(route('api.v1.app-cases.config'))->assertJson(['carries' => true]);

        // Lighting off: kept, nothing lit; on later, the next sign lights it.
        app(VelitaSettings::class)->fill(['networkEnabled' => false])->save();
        $r = $this->phone();
        $this->send([$this->meeting($this->phone(), $r)], [$this->carry($case, $post->petable_id, $this->phone(), $r)])->assertJson(['lit' => 0]);
        app(VelitaSettings::class)->fill(['networkEnabled' => true])->save();
        $this->send([$this->meeting($this->phone(), $r)], [])->assertJson(['lit' => 1]);

        // A closed post takes none.
        $post->update(['status' => PostStatus::REUNITED->value]);
        $r2 = $this->phone();
        $this->send([$this->meeting($this->phone(), $r2)], [$this->carry($case, $post->petable_id, $this->phone(), $r2)])->assertJson(['lit' => 0]);

        MobileAppSettings::fake(['acceptSubmissions' => false, 'relayKnocks' => false, 'acceptSightings' => true, 'acceptReports' => true, 'acceptCarries' => false]);
        $this->send([], [])->assertStatus(503);
        $this->getJson(route('api.v1.app-cases.config'))->assertJson(['carries' => false]);
    }

    public function test_phones_read_what_the_network_did_for_posts_without_sending_a_key(): void
    {
        [$post, $case] = $this->published();
        $quiet = $this->lostPost();
        $witness = $this->phone();
        foreach ([$this->phone(), $this->phone()] as $r) {
            $this->send([$this->meeting($witness, $r)], [$this->carry($case, $post->petable_id, $this->phone(), $r)]);
        }

        $this->postJson(route('api.v1.app-spread.status'), ['pets' => [$post->petable_id, $quiet->petable_id, 999999]])
            ->assertOk()
            ->assertExactJson(['pets' => [
                (string) $post->petable_id => ['lit' => 2, 'bumped_at' => now()->toIso8601String()],
                (string) $quiet->petable_id => ['lit' => 0, 'bumped_at' => null],
            ]]);

        $this->postJson(route('api.v1.app-spread.status'), ['pets' => [999999]])->assertExactJson(['pets' => []]);
        app(VelitaSettings::class)->fill(['networkEnabled' => false])->save();
        $this->postJson(route('api.v1.app-spread.status'), ['pets' => [$post->petable_id]])->assertExactJson(['pets' => []]);
    }

    // ── helpers ──────────────────────────────────────────────

    private function lostPost(): LostPet
    {
        return LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'expires_at' => now()->addDays(30), 'bumped_at' => now()->subDays(3)]);
    }

    /**
     * A post published from a phone: the post, its case id and the author's key pair.
     *
     * @return array{0: LostPet, 1: string, 2: array{0: string, 1: string}}
     */
    private function published(): array
    {
        $post = $this->lostPost();
        $author = $this->phone();
        $case = (string) Str::ulid();
        $form = FormSubmission::factory()->create(['reportable_type' => $post->getMorphClass(), 'reportable_id' => $post->id]);
        AppCaseSubmission::factory()->verified()->create(['author_key' => $author[0], 'case_id' => $case, 'form_submission_id' => $form->id]);

        return [$post, $case, $author];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function phone(): array
    {
        $pair = sodium_crypto_sign_keypair();

        return [AppCaseSignature::toBase64Url(sodium_crypto_sign_publickey($pair)), sodium_crypto_sign_secretkey($pair)];
    }

    private static function text(string $s): string
    {
        return (strlen($s) < 24 ? chr(0x60 | strlen($s)) : chr(0x78).chr(strlen($s))).$s;
    }

    private static function uint(int $n): string
    {
        return match (true) {
            $n < 24 => chr($n),
            $n < 256 => chr(0x18).chr($n),
            $n < 65536 => chr(0x19).pack('n', $n),
            default => chr(0x1A).pack('N', $n),
        };
    }

    /**
     * @param  array{0: string, 1: string}  $giver
     * @param  array{0: string, 1: string}  $receiver
     * @return array{t: string, g: string, r: string}
     */
    private function carry(string $case, int $pet, array $giver, array $receiver, string $week = '2026-W50'): array
    {
        $tuple = chr(0x87).self::text('c').chr(0x01).self::text($case).self::uint($pet).self::text($giver[0]).self::text($receiver[0]).self::text($week);

        return [
            't' => AppCaseSignature::toBase64Url($tuple),
            'g' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($tuple, $giver[1])),
            'r' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($tuple, $receiver[1])),
        ];
    }

    /**
     * @param  array{0: string, 1: string}  $signer
     * @param  array{0: string, 1: string}  $subject
     * @return array{t: string, s: string}
     */
    private function meeting(array $signer, array $subject, string $week = '2026-W50'): array
    {
        $tuple = chr(0x85).self::text('m').chr(0x01).self::text($signer[0]).self::text($subject[0]).self::text($week);

        return ['t' => AppCaseSignature::toBase64Url($tuple), 's' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($tuple, $signer[1]))];
    }

    /**
     * @param  list<array{t: string, s: string}>  $meetings
     * @param  list<array{t: string, g: string, r: string}>  $carries
     */
    private function send(array $meetings, array $carries): TestResponse
    {
        return $this->postJson(route('api.v1.app-spread.carries.store'), ['meetings' => $meetings, 'carries' => $carries]);
    }
}
