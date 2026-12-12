<?php

namespace Tests\Feature;

use App\Actions\AcceptTermsAtSignup;
use App\Console\Commands\PruneAbandonedSignups;
use App\Http\Controllers\TermsAndConditionsController;
use App\Models\LostPet;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Services\Legal\TermsArchive;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\MocksRecaptcha;
use Tests\TestCase;

#[CoversClass(AcceptTermsAtSignup::class)]
#[CoversClass(PruneAbandonedSignups::class)]
#[CoversClass(TermsAndConditionsController::class)]
class SignupTest extends TestCase
{
    use DatabaseTransactions;
    use MocksRecaptcha;

    public function test_registering_accepts_the_terms_and_goes_straight_on(): void
    {
        $this->fakeRecaptcha();

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])->post('/register', [
            'g-recaptcha-response' => 'test-token',
            'name' => 'Nueva',
            'email' => 'nueva@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(RouteServiceProvider::HOME);

        $user = User::query()->where('email', 'nueva@example.com')->sole();
        $this->assertTrue($user->hasCompletedSignup());
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertSame(app(TermsArchive::class)->currentVersion(), $user->terms_version);
        $this->assertSame('203.0.113.7', $user->terms_accepted_ip);
    }

    public function test_the_register_and_login_screens_say_creating_the_account_accepts_the_terms(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('Al crear tu cuenta aceptás los');
        $this->get(route('login'))->assertOk()->assertSee('Al crear tu cuenta aceptás los');
    }

    public function test_the_old_welcome_step_sends_home(): void
    {
        $this->actingAs(User::factory()->pendingSignup()->create())
            ->get('/bienvenida')
            ->assertRedirect('/');
    }

    public function test_accounts_left_at_the_old_step_are_never_stopped(): void
    {
        $this->actingAs(User::factory()->pendingSignup()->create())->get(route('pets.mine'))->assertOk();
    }

    public function test_the_animal_protection_law_lives_on_the_terms_page(): void
    {
        $this->get(route('terms'))
            ->assertOk()
            ->assertSee('id="ley-14346"', false)
            ->assertSee('Ley Nacional 14.346');
    }

    public function test_unconfirmed_accounts_that_own_nothing_are_pruned_after_the_wait(): void
    {
        $abandoned = User::factory()->unverified()->create(['created_at' => now()->subDays(31)]);
        $recent = User::factory()->unverified()->create(['created_at' => now()->subDays(5)]);
        $withPost = User::factory()->unverified()->create(['created_at' => now()->subDays(31)]);
        LostPet::factory()->create(['user_id' => $withPost->id]);
        $confirmed = User::factory()->create(['created_at' => now()->subDays(60)]);

        $this->artisan('app:prune-abandoned-signups', ['--dry-run' => true])->assertSuccessful();
        $this->assertModelExists($abandoned);

        $this->artisan('app:prune-abandoned-signups')->assertSuccessful();

        $this->assertModelMissing($abandoned);
        $this->assertModelExists($recent);
        $this->assertModelExists($withPost);
        $this->assertModelExists($confirmed);
        $this->assertDatabaseCount('banned_identifiers', 0);
    }
}
