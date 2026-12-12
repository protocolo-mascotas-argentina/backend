<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\View\Components\GuestLayout;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(GuestLayout::class)]
class AuthScreensLayoutTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @return array<string, array{0: string}>
     */
    public static function guestScreens(): array
    {
        return [
            'login' => ['/login'],
            'register' => ['/register'],
            'forgot password' => ['/forgot-password'],
            'reset password' => ['/reset-password/some-token'],
        ];
    }

    #[DataProvider('guestScreens')]
    public function test_guest_screens_render_inside_the_minimal_chrome(string $uri): void
    {
        $response = $this->get($uri);

        $response->assertOk();
        $response->assertSee('misionmascota-logo-horizontal.png', false);
        $response->assertSee('Volver al inicio');
        $response->assertSee(route('terms'), false);
        $response->assertSee(route('privacy'), false);
        $response->assertSee(route('withdrawal.create'), false);
        $response->assertDontSee('misionmascota-logo-landing.png', false);
        $response->assertDontSee('id="mobile-menu"', false);
        $response->assertDontSee('dui-footer', false);
    }

    public function test_verify_email_screen_renders_inside_the_public_site_chrome(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/verify-email');

        $response->assertOk();
        $response->assertSee('misionmascota-logo-horizontal.png', false);
        $response->assertSee('Verificá tu email');
    }

    public function test_confirm_password_screen_renders_inside_the_public_site_chrome(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/confirm-password');

        $response->assertOk();
        $response->assertSee('misionmascota-logo-horizontal.png', false);
        $response->assertSee('Confirmá tu contraseña');
    }

    public function test_login_links_to_register_and_password_recovery(): void
    {
        $response = $this->get('/login');

        $response->assertSee('Iniciá sesión');
        $response->assertSee('aria-current="page"', false);
        $response->assertSee(route('register'), false);
        $response->assertSee(route('password.request'), false);
        $response->assertSee('Continuar con Google');
        $response->assertDontSee('te contactaremos');
    }

    public function test_remember_me_is_checked_by_default(): void
    {
        $response = $this->get('/login');

        $this->assertMatchesRegularExpression('/<input id="remember_me"[^>]*\bchecked\b/', $response->getContent());
    }

    public function test_remember_me_stays_unticked_after_a_failed_attempt_without_it(): void
    {
        $user = User::factory()->create();

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertRedirect('/login');

        $response = $this->get('/login');

        $this->assertDoesNotMatchRegularExpression('/<input id="remember_me"[^>]*\bchecked\b/', $response->getContent());
    }

    public function test_remember_me_stays_ticked_after_a_failed_attempt_with_it(): void
    {
        $user = User::factory()->create();

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
            'remember' => 'on',
        ]);

        $response = $this->get('/login');

        $this->assertMatchesRegularExpression('/<input id="remember_me"[^>]*\bchecked\b/', $response->getContent());
    }

    public function test_register_keeps_password_confirmation_and_explains_the_rules(): void
    {
        $response = $this->get('/register');

        $response->assertSee('name="password_confirmation"', false);
        $response->assertSee('Mínimo 8 caracteres.');
        $response->assertSee('Las contraseñas no coinciden.');
        $response->assertSee('Ves las posibles coincidencias en tu panel.');
        $response->assertSee('Registrarme con Google');
        $response->assertSee(route('login'), false);
    }
}
