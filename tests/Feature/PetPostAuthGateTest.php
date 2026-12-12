<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\MocksRecaptcha;
use Tests\TestCase;

/**
 * Publishing a lost, found or seen case is reserved for verified accounts: a
 * post is a promise that somebody answers the phone, and an account is the only
 * handle the platform keeps on the family behind it. Reporting a loose pet
 * through /avistaje stays open — that flow is for passers-by.
 */
#[CoversNothing]
class PetPostAuthGateTest extends TestCase
{
    use DatabaseTransactions;
    use MocksRecaptcha;

    /**
     * @return array<string, array{0: string}>
     */
    public static function formRoutes(): array
    {
        return [
            'lost dogs' => ['lost-dogs'],
            'lost cats' => ['lost-cats'],
            'found dogs' => ['found-dogs'],
            'found cats' => ['found-cats'],
            'seen dogs' => ['seen-dogs'],
            'seen cats' => ['seen-cats'],
            'seen pets' => ['seen-pets'],
        ];
    }

    #[DataProvider('formRoutes')]
    public function test_a_guest_cannot_open_the_form(string $route): void
    {
        $response = $this->get(route($route.'.create'));

        $response->assertRedirect(route('login'));
    }

    #[DataProvider('formRoutes')]
    public function test_a_guest_cannot_post_the_form(string $route): void
    {
        $response = $this->post(route($route.'.store'), []);

        $response->assertRedirect(route('login'));
        $this->assertSame(0, FormSubmission::query()->count());
    }

    #[DataProvider('formRoutes')]
    public function test_an_unverified_account_cannot_open_the_form(string $route): void
    {
        $response = $this
            ->actingAs(User::factory()->unverified()->create())
            ->get(route($route.'.create'));

        $response->assertRedirect(route('verification.notice'));
    }

    #[DataProvider('formRoutes')]
    public function test_an_unverified_account_cannot_post_the_form(string $route): void
    {
        $response = $this
            ->actingAs(User::factory()->unverified()->create())
            ->post(route($route.'.store'), []);

        $response->assertRedirect(route('verification.notice'));
        $this->assertSame(0, FormSubmission::query()->count());
    }

    #[DataProvider('formRoutes')]
    public function test_a_verified_account_reaches_the_form(string $route): void
    {
        $response = $this
            ->actingAs(User::factory()->create())
            ->get(route($route.'.create'));

        $response->assertOk();
    }

    public function test_the_guest_is_returned_to_the_form_after_logging_in(): void
    {
        $this->get(route('lost-dogs.create'))->assertRedirect(route('login'));

        $this->assertSame(route('lost-dogs.create'), session('url.intended'));
    }

    public function test_reporting_a_loose_pet_stays_open_to_passers_by(): void
    {
        $this->get(route('quick-sighting.create'))->assertOk();
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function bouncedForms(): array
    {
        return [
            'lost dogs' => ['lost-dogs', 'publicar a tu mascota perdida'],
            'lost cats' => ['lost-cats', 'publicar a tu mascota perdida'],
            'found dogs' => ['found-dogs', 'publicar la mascota que encontraste'],
            'found cats' => ['found-cats', 'publicar la mascota que encontraste'],
            'seen dogs' => ['seen-dogs', 'dar aviso de la mascota que viste'],
            'seen cats' => ['seen-cats', 'dar aviso de la mascota que viste'],
            'seen pets' => ['seen-pets', 'dar aviso de la mascota que viste'],
        ];
    }

    #[DataProvider('bouncedForms')]
    public function test_the_login_screen_says_why_the_family_is_there(string $route, string $expected): void
    {
        $this->get(route($route.'.create'));

        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Necesitás una cuenta para publicar.');
        $response->assertSee('te llevamos de vuelta al formulario para '.$expected.'.', false);
        $response->assertSee(route('register'), false);
    }

    #[DataProvider('bouncedForms')]
    public function test_the_register_screen_says_why_the_family_is_there(string $route, string $expected): void
    {
        $this->get(route($route.'.create'));

        $response = $this->get(route('register'));

        $response->assertOk();
        $response->assertSee('Necesitás una cuenta para publicar.');
        $response->assertSee('volvés directo al formulario para '.$expected.'.', false);
    }

    public function test_the_register_screen_stays_quiet_for_someone_who_just_came_to_sign_up(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
        $response->assertDontSee('Necesitás una cuenta para publicar.');
    }

    /**
     * The promise the register screen makes: sign up, verify, and the
     * verification link puts the family back on the form they came for.
     */
    public function test_verifying_after_signing_up_returns_the_family_to_the_form(): void
    {
        $this->get(route('lost-dogs.create'))->assertRedirect(route('login'));

        $this->fakeRecaptcha();

        $this->post(route('register'), [
            'g-recaptcha-response' => 'test-token',
            'name' => 'Ana Diaz',
            'email' => 'ana@example.com',
            'password' => 'password-that-holds',
            'password_confirmation' => 'password-that-holds',
        ])->assertRedirect(route('lost-dogs.create'));

        $user = User::query()->where('email', 'ana@example.com')->sole();
        $this->assertNull($user->email_verified_at);

        $this->get(route('lost-dogs.create'))->assertRedirect();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)],
        );

        $this->actingAs($user)->get($verificationUrl)->assertRedirect(route('lost-dogs.create'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_the_login_screen_stays_quiet_for_someone_who_just_came_to_log_in(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertDontSee('Necesitás una cuenta para publicar.');
    }

    public function test_the_login_screen_stays_quiet_when_bounced_from_an_unrelated_page(): void
    {
        $this->get(route('dashboard'));

        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertDontSee('Necesitás una cuenta para publicar.');
    }
}
