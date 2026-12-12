<?php

namespace Tests\Feature\MobileApp;

use App\Http\Controllers\API\V1\AppRelayController;
use App\Models\AppRelayKnock;
use App\Services\MobileApp\AppCaseSignature;
use App\Services\MobileApp\KnockRelay;
use App\Services\MobileApp\MiniCbor;
use App\Settings\MobileAppSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * The site carries the phone app's knocks without reading them: it keeps
 * signed tuples byte for byte and hands each to the phone it is meant for.
 */
#[CoversClass(AppRelayController::class)]
#[CoversClass(KnockRelay::class)]
#[CoversClass(MiniCbor::class)]
class KnockRelayTest extends TestCase
{
    use RefreshDatabase;

    private const string CASE_ID = '01KBXQ3M7Z8Y6W5V4T3S2R1Q0P';

    /** A knock written and signed by mm-mobile itself (cbor-x + WebCrypto), at 1796000000123 ms. */
    private const array APP_FIXTURE = [
        'pk' => 'tYJtXRC8BHMU_1kuVSnI_NaJ9q6QrmgFDc8BZLvyZts',
        't' => 'h2FrAXgaMDFLQlhRM003WjhZNlc1VjRUM1MyUjFRMFD2-0J6Ip8Sh7AAeCt0WUp0WFJDOEJITVVfMWt1VlNuSV9OYUo5cTZRcm1nRkRjOEJaTHZ5WnRzWFAAAQIDBAUGBwgJCgsMDQ4PEBESExQVFhcYGRobHB0eHyAhIiMkJSYnKCkqKywtLi8wMTIzNDU2Nzg5Ojs8PT4_QEFCQ0RFRkdISUpLTE1OTw',
        's' => 'GUa0IMSIJn3Q95AUwrh_B1_avDMjNUsAIB2zqV0Yjn_eTN5eOJFSQwfI9baeY209kbyJLbqAhRRIPq-5Xzc6Dw',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        MobileAppSettings::fake(['acceptSubmissions' => false, 'relayKnocks' => true]);
        Carbon::setTestNow(Carbon::createFromTimestampMs(1796000600000));
    }

    public function test_a_knock_written_by_the_app_is_accepted_byte_for_byte(): void
    {
        $this->postJson(route('api.v1.app-relay.knocks.store'), ['knocks' => [self::APP_FIXTURE]])
            ->assertOk()
            ->assertJson(['stored' => [self::APP_FIXTURE['s']], 'rejected' => 0]);

        $row = AppRelayKnock::query()->sole();
        $this->assertSame(self::APP_FIXTURE['pk'].'@1796000000123', $row->knock_key);
        $this->assertSame(self::CASE_ID, $row->case_id);
        $this->assertNull($row->recipient_key);
        $this->assertSame(AppCaseSignature::fromBase64Url(self::APP_FIXTURE['t']), $row->tuple);
        $this->assertSame(Carbon::createFromTimestampMs(1796000000123)->addDays(60)->getTimestamp(), $row->expires_at->getTimestamp());
    }

    public function test_the_case_owner_fetches_the_knock_and_nobody_reads_another_keys_replies(): void
    {
        $this->postJson(route('api.v1.app-relay.knocks.store'), ['knocks' => [self::APP_FIXTURE]])->assertOk();
        [$owner, $ownerSecret] = $this->phone();

        $pulled = $this->pull($owner, $ownerSecret, [self::CASE_ID])->assertOk()->json();
        $this->assertCount(1, $pulled['knocks']);
        $this->assertSame(self::APP_FIXTURE['t'], $pulled['knocks'][0]['t']);
        $this->assertSame(self::APP_FIXTURE['s'], $pulled['knocks'][0]['s']);
        $this->assertFalse($pulled['more']);

        // The cursor moves past what was fetched.
        $this->assertSame([], $this->pull($owner, $ownerSecret, [self::CASE_ID], $pulled['next'])->json('knocks'));

        // The owner replies to the finder; only the finder's key fetches it.
        [$tuple, $sig] = $this->knock($owner, $ownerSecret, re: self::APP_FIXTURE['pk']);
        $this->postJson(route('api.v1.app-relay.knocks.store'), ['knocks' => [['t' => $tuple, 's' => $sig]]])->assertJson(['rejected' => 0]);

        [$stranger, $strangerSecret] = $this->phone();
        $this->assertCount(1, $this->pull($stranger, $strangerSecret, [self::CASE_ID])->json('knocks')); // the knock on the case, as any carrier sees it
        $this->assertSame([], $this->pull($owner, $ownerSecret, [])->json('knocks')); // never its own

        // Someone else's key cannot be used to pull.
        $this->postJson(route('api.v1.app-relay.knocks.pull'), [
            'au' => self::APP_FIXTURE['pk'], 't' => now()->getTimestampMs(), 'after' => 0, 'cases' => [],
            'sig' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached('x', $strangerSecret)).'AA',
        ])->assertUnprocessable();
    }

    public function test_tampered_old_or_misshapen_knocks_are_refused(): void
    {
        [$pk, $secret] = $this->phone();

        $tampered = AppCaseSignature::fromBase64Url(self::APP_FIXTURE['t']);
        $tampered[strlen($tampered) - 1] = chr(0xFF);
        [$old, $oldSig] = $this->knock($pk, $secret, time: now()->subDays(61)->getTimestampMs());
        [$shortBox, $shortSig] = $this->knock($pk, $secret, box: str_repeat('x', 10));
        [$self, $selfSig] = $this->knock($pk, $secret, re: $pk);

        $this->postJson(route('api.v1.app-relay.knocks.store'), ['knocks' => [
            ['t' => AppCaseSignature::toBase64Url($tampered), 's' => self::APP_FIXTURE['s']],
            ['t' => $old, 's' => $oldSig],
            ['t' => $shortBox, 's' => $shortSig],
            ['t' => $self, 's' => $selfSig],
            ['t' => 'gA', 's' => self::APP_FIXTURE['s']], // an empty array
        ]])->assertOk()->assertJson(['stored' => [], 'rejected' => 5]);

        $this->assertSame(0, AppRelayKnock::query()->count());
    }

    public function test_a_sender_gets_the_same_caps_as_on_the_phones(): void
    {
        [$pk, $secret] = $this->phone();
        $base = now()->getTimestampMs();

        $knocks = [];
        for ($i = 0; $i < KnockRelay::MAX_PER_TARGET + 1; $i++) {
            [$t, $s] = $this->knock($pk, $secret, time: $base - $i);
            $knocks[] = ['t' => $t, 's' => $s];
        }

        $this->postJson(route('api.v1.app-relay.knocks.store'), ['knocks' => $knocks])
            ->assertJson(['rejected' => 1]);

        // Sending them again is not an error: the phone just learns they are there.
        $this->postJson(route('api.v1.app-relay.knocks.store'), ['knocks' => array_slice($knocks, 0, 2)])
            ->assertJson(['rejected' => 0])
            ->assertJsonCount(2, 'stored');

        $this->assertSame(KnockRelay::MAX_PER_TARGET, AppRelayKnock::query()->count());
    }

    public function test_with_the_switch_off_new_knocks_are_refused_but_held_ones_are_delivered(): void
    {
        $this->postJson(route('api.v1.app-relay.knocks.store'), ['knocks' => [self::APP_FIXTURE]])->assertOk();
        MobileAppSettings::fake(['acceptSubmissions' => false, 'relayKnocks' => false]);

        $this->getJson(route('api.v1.app-cases.config'))->assertJson(['relay' => false]);

        [$pk, $secret] = $this->phone();
        [$t, $s] = $this->knock($pk, $secret);
        $this->postJson(route('api.v1.app-relay.knocks.store'), ['knocks' => [['t' => $t, 's' => $s]]])->assertStatus(503);

        $this->assertCount(1, $this->pull($pk, $secret, [self::CASE_ID])->json('knocks'));
    }

    public function test_expired_knocks_are_neither_served_nor_kept(): void
    {
        $this->postJson(route('api.v1.app-relay.knocks.store'), ['knocks' => [self::APP_FIXTURE]])->assertOk();
        Carbon::setTestNow(now()->addDays(61));
        [$pk, $secret] = $this->phone();

        $this->assertSame([], $this->pull($pk, $secret, [self::CASE_ID])->json('knocks'));

        $this->artisan('model:prune', ['--model' => [AppRelayKnock::class]])->assertSuccessful();
        $this->assertSame(0, AppRelayKnock::query()->count());
    }

    /**
     * @return array{0: string, 1: string} public key (base64url) and secret key
     */
    private function phone(): array
    {
        $pair = sodium_crypto_sign_keypair();

        return [AppCaseSignature::toBase64Url(sodium_crypto_sign_publickey($pair)), sodium_crypto_sign_secretkey($pair)];
    }

    /**
     * @param  list<string>  $cases
     */
    private function pull(string $pk, string $secret, array $cases, int $after = 0): TestResponse
    {
        $t = now()->getTimestampMs();
        $message = AppCaseSignature::message('relay-pull', $pk, $t, [(string) $after, implode(',', $cases)]);

        return $this->postJson(route('api.v1.app-relay.knocks.pull'), [
            'au' => $pk,
            't' => $t,
            'sig' => AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($message, $secret)),
            'after' => $after,
            'cases' => $cases,
        ]);
    }

    /**
     * A knock tuple encoded the way cbor-x does (time as float64) and signed.
     *
     * @return array{0: string, 1: string} tuple and signature, base64url
     */
    private function knock(string $pk, string $secret, ?string $re = null, ?int $time = null, ?string $box = null): array
    {
        $text = fn (string $s) => (strlen($s) < 24 ? chr(0x60 | strlen($s)) : chr(0x78).chr(strlen($s))).$s;
        $box ??= random_bytes(100);
        $tuple = chr(0x87).$text('k').chr(0x01).$text(self::CASE_ID)
            .($re === null ? chr(0xF6) : $text($re))
            .chr(0xFB).pack('E', (float) ($time ?? now()->getTimestampMs()))
            .$text($pk)
            .(strlen($box) < 24 ? chr(0x40 | strlen($box)) : chr(0x58).chr(strlen($box))).$box;

        return [AppCaseSignature::toBase64Url($tuple), AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($tuple, $secret))];
    }
}
