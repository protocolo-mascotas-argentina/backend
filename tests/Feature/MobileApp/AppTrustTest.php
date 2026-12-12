<?php

namespace Tests\Feature\MobileApp;

use App\Enums\AppReportReason;
use App\Enums\AppTombstoneKind;
use App\Http\Controllers\API\V1\AppTrustController;
use App\Models\AppCaseSubmission;
use App\Models\AppModerationTombstone;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Services\MobileApp\AppCaseSignature;
use App\Services\MobileApp\AppModerationKey;
use App\Services\MobileApp\AppTrust;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * The site vouches for a phone key: how many posts it published here after
 * the e-mail code and how many ended reunited, signed by the moderation
 * operational key under its root certificate (prefix mm-attest/1).
 */
#[CoversClass(AppTrustController::class)]
#[CoversClass(AppTrust::class)]
#[CoversClass(AppModerationKey::class)]
class AppTrustTest extends TestCase
{
    use RefreshDatabase;

    private string $secret;

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);

        $pair = sodium_crypto_sign_keypair();
        $this->secret = sodium_crypto_sign_secretkey($pair);
        $this->key = AppCaseSignature::toBase64Url(sodium_crypto_sign_publickey($pair));

        $root = sodium_crypto_sign_keypair();
        $op = AppModerationKey::generate();
        $from = now()->subDay()->getTimestampMs();
        $until = now()->addYear()->getTimestampMs();
        $certSig = AppCaseSignature::toBase64Url(sodium_crypto_sign_detached(AppModerationKey::certMessage($op['public'], $from, $until), sodium_crypto_sign_secretkey($root)));
        config(['services.mobile_app.moderation_key' => $op['seed'], 'services.mobile_app.moderation_cert' => "$from.$until.$certSig"]);
    }

    public function test_it_signs_verified_and_reunited_counts_for_the_key_that_asks(): void
    {
        $this->published(PostStatus::REUNITED);
        $this->published(PostStatus::ACTIVE);
        AppCaseSubmission::factory()->create(['author_key' => $this->key]); // never verified: not counted
        AppCaseSubmission::factory()->verified()->create(); // someone else's

        $a = $this->ask()->assertOk()->json('attestation');

        $this->assertSame([$this->key, 2, 1, ''], [$a['pk'], $a['verified'], $a['reunited'], $a['member']]);
        $this->assertEqualsWithDelta(now()->addDays(AppTrust::VALID_DAYS)->getTimestampMs(), $a['until'], 5000);
        $message = AppModerationKey::attestationMessage($a['pk'], $a['verified'], $a['reunited'], $a['member'], $a['t'], $a['until'], $a['op']);
        $this->assertTrue(sodium_crypto_sign_verify_detached((string) AppCaseSignature::fromBase64Url($a['sig']), $message, (string) AppCaseSignature::fromBase64Url($a['op'])));
        $this->assertStringStartsWith('mm-attest/1', $message);
    }

    public function test_nothing_to_vouch_for_without_a_verified_post_or_for_a_removed_key(): void
    {
        $this->ask()->assertNotFound()->assertJson(['status' => 'none']);

        $this->published(PostStatus::ACTIVE);
        AppModerationTombstone::query()->create([
            'kind' => AppTombstoneKind::Author, 'target' => $this->key, 'reason' => AppReportReason::Scam,
            'issued_ms' => 1, 'until_ms' => 2, 'op_key' => 'x', 'signature' => 'x', 'cert_from_ms' => 1, 'cert_until_ms' => 2, 'cert_signature' => 'x',
        ]);
        $this->ask()->assertNotFound();
    }

    public function test_it_refuses_a_bad_or_stale_signature_and_says_so_when_the_key_is_not_set(): void
    {
        $this->published(PostStatus::ACTIVE);
        $this->ask(now()->subHour()->getTimestampMs())->assertUnprocessable();
        $this->postJson(route('api.v1.app-trust.attestation'), ['au' => $this->key, 't' => now()->getTimestampMs(), 'sig' => str_repeat('A', 86)])->assertUnprocessable();

        config(['services.mobile_app.moderation_cert' => '']);
        $this->ask()->assertServiceUnavailable();
    }

    private function ask(?int $t = null): TestResponse
    {
        $t ??= now()->getTimestampMs();
        $sig = AppCaseSignature::toBase64Url(sodium_crypto_sign_detached(AppCaseSignature::message('attest', $this->key, $t, []), $this->secret));

        return $this->postJson(route('api.v1.app-trust.attestation'), ['au' => $this->key, 't' => $t, 'sig' => $sig]);
    }

    private function published(PostStatus $status): void
    {
        $post = LostPet::factory()->create(['status' => $status->value]);
        $form = FormSubmission::factory()->create(['reportable_type' => $post->getMorphClass(), 'reportable_id' => $post->id]);
        AppCaseSubmission::factory()->verified()->create(['author_key' => $this->key, 'form_submission_id' => $form->id]);
    }
}
