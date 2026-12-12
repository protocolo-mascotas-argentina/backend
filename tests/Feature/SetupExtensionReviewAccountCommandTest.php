<?php

namespace Tests\Feature;

use App\Console\Commands\Support\SetupExtensionReviewAccount;
use App\Models\User;
use App\Services\AiCredits\AiConsentService;
use App\Services\AiCredits\AiCreditLedger;
use App\Services\PhotoLookup\ExtensionTokens;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(SetupExtensionReviewAccount::class)]
class SetupExtensionReviewAccountCommandTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_creates_a_ready_to_use_review_account(): void
    {
        $this->artisan('app:setup-extension-review-account', [
            'email' => 'Reviewer@Example.test',
            '--password' => 'secret-pass-123',
            '--credits' => 30,
        ])->assertSuccessful();

        $user = User::query()->where('email', 'reviewer@example.test')->firstOrFail();

        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertTrue(app(AiConsentService::class)->hasConsented($user));
        $this->assertSame(30, app(AiCreditLedger::class)->balance($user));
        $this->assertTrue(Hash::check('secret-pass-123', $user->password));
        $this->assertFalse($user->roles()->exists());
    }

    public function test_running_again_tops_up_credits_and_rotates_the_password(): void
    {
        $this->artisan('app:setup-extension-review-account', ['email' => 'reviewer@example.test', '--password' => 'first-pass-123', '--credits' => 30])->assertSuccessful();

        $user = User::query()->where('email', 'reviewer@example.test')->firstOrFail();
        app(AiCreditLedger::class)->grant($user, 5, 'extra');

        $this->artisan('app:setup-extension-review-account', ['email' => 'reviewer@example.test', '--password' => 'second-pass-123', '--credits' => 30])->assertSuccessful();

        $user->refresh();
        $this->assertSame(1, User::query()->where('email', 'reviewer@example.test')->count());
        $this->assertSame(35, app(AiCreditLedger::class)->balance($user));
        $this->assertTrue(Hash::check('second-pass-123', $user->password));
    }

    public function test_it_refuses_staff_accounts(): void
    {
        $staff = User::factory()->create(['email' => 'staff@example.test']);
        Permission::findOrCreate('system');
        $staff->givePermissionTo('system');
        $hash = $staff->password;

        $this->artisan('app:setup-extension-review-account', ['email' => 'staff@example.test'])->assertFailed();

        $this->assertSame($hash, $staff->refresh()->password);
    }

    public function test_revoke_scrambles_the_password_and_disconnects_the_extension(): void
    {
        $this->artisan('app:setup-extension-review-account', ['email' => 'reviewer@example.test', '--password' => 'review-pass-123'])->assertSuccessful();

        $user = User::query()->where('email', 'reviewer@example.test')->firstOrFail();
        app(ExtensionTokens::class)->issue($user);

        $this->artisan('app:setup-extension-review-account', ['email' => 'reviewer@example.test', '--revoke' => true])->assertSuccessful();

        $user->refresh();
        $this->assertFalse(Hash::check('review-pass-123', $user->password));
        $this->assertSame(0, $user->tokens()->where('name', ExtensionTokens::NAME)->count());
    }
}
