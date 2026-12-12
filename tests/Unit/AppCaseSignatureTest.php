<?php

namespace Tests\Unit;

use App\Services\MobileApp\AppCaseSignature;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * The phone signs with WebCrypto, the site checks with libsodium: a vector
 * made by the app (mm-mobile test/publish.test.ts) must pass here unchanged.
 */
#[CoversClass(AppCaseSignature::class)]
class AppCaseSignatureTest extends TestCase
{
    private const string AUTHOR = '6kpsY-KcUgq-9VB7Ey7F-ZVHdq6-vnuSQh7qaRRG0iw';

    private const string SIGNATURE = 'XahbjFBCsHbb6Np0Yq9YYdc4knBM3iznjZeY-XjuT5x7m3UbxjGgwWA1jneVGoQmPiIGG7sbHcz_DGrLet2vBA';

    private const int TIME = 1765000000000;

    public function test_a_signature_made_by_the_app_verifies(): void
    {
        Carbon::setTestNow(Carbon::createFromTimestampMs(self::TIME));

        $this->assertTrue(app(AppCaseSignature::class)->verify('close', self::AUTHOR, self::TIME, self::SIGNATURE, ['01JAAAAAAAAAAAAAAAAAAAAAAA', 'R']));
    }

    public function test_any_changed_field_breaks_it(): void
    {
        Carbon::setTestNow(Carbon::createFromTimestampMs(self::TIME));
        $signature = app(AppCaseSignature::class);

        $this->assertFalse($signature->verify('close', self::AUTHOR, self::TIME, self::SIGNATURE, ['01JAAAAAAAAAAAAAAAAAAAAAAA', 'I']));
        $this->assertFalse($signature->verify('submit', self::AUTHOR, self::TIME, self::SIGNATURE, ['01JAAAAAAAAAAAAAAAAAAAAAAA', 'R']));
        $this->assertFalse($signature->verify('close', self::AUTHOR, self::TIME, 'not-a-signature', ['01JAAAAAAAAAAAAAAAAAAAAAAA', 'R']));
    }

    public function test_it_expires_outside_the_window(): void
    {
        Carbon::setTestNow(Carbon::createFromTimestampMs(self::TIME)->addSeconds(AppCaseSignature::WINDOW_SECONDS + 1));

        $this->assertFalse(app(AppCaseSignature::class)->verify('close', self::AUTHOR, self::TIME, self::SIGNATURE, ['01JAAAAAAAAAAAAAAAAAAAAAAA', 'R']));
    }
}
