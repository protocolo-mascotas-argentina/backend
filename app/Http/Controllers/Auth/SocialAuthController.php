<?php

namespace App\Http\Controllers\Auth;

use App\Actions\AcceptTermsAtSignup;
use App\Enums\BannedIdentifierType;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\NotBannedEmail;
use App\Services\Bans\BanList;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\SocialiteServiceProvider;

class SocialAuthController extends Controller
{
    /**
     * Redirect to Google OAuth provider.
     */
    public function redirectToGoogle(): RedirectResponse
    {
        Log::info('Google OAuth: Iniciando redirección a Google', [
            'client_id_configured' => ! empty(config('services.google.client_id')),
            'client_secret_configured' => ! empty(config('services.google.client_secret')),
            'redirect_uri' => config('services.google.redirect'),
        ]);

        try {
            return Socialite::driver('google')->redirect();
        } catch (\Exception $e) {
            Log::error('Google OAuth: Error al redirigir a Google', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->route('login')->withErrors([
                'email' => 'Error de configuración de Google OAuth. Verifica las credenciales.',
            ]);
        }
    }

    /**
     * Handle Google OAuth callback.
     */
    public function handleGoogleCallback(): RedirectResponse
    {
        Log::info('Google OAuth: Recibiendo callback de Google');

        try {
            $googleUser = Socialite::driver('google')->user();

            Log::info('Google OAuth: Usuario obtenido de Google', [
                'google_id' => $googleUser->getId(),
                'email' => $googleUser->getEmail(),
                'name' => $googleUser->getName(),
                'avatar' => $googleUser->getAvatar(),
            ]);

            $user = User::where('google_id', $googleUser->getId())
                ->orWhere('email', $googleUser->getEmail())
                ->first();

            if ($this->isBlockedByBanList($user, $googleUser->getId(), $googleUser->getEmail())) {
                return $this->redirectBlockedSignup('Google', $googleUser->getEmail());
            }

            if ($user) {
                Log::info('Google OAuth: Usuario existente encontrado', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'had_google_id' => ! empty($user->google_id),
                ]);

                // Update existing user with Google ID and avatar if not set
                if (! $user->google_id) {
                    $user->google_id = $googleUser->getId();
                    Log::info('Google OAuth: Google ID agregado a usuario existente');
                }

                if (! $user->avatar) {
                    $user->avatar = $googleUser->getAvatar();
                    Log::info('Google OAuth: Avatar agregado a usuario existente');
                }

                $user->save();
            } else {
                Log::info('Google OAuth: Creando nuevo usuario');

                $username = $this->generateUniqueUsername($googleUser->getName());

                $user = User::create([
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'username' => $username,
                    'password' => Hash::make(Str::random(24)),
                    'email_verified_at' => now(),
                ]);

                Log::info('Google OAuth: Nuevo usuario creado', [
                    'user_id' => $user->id,
                    'username' => $username,
                    'email' => $user->email,
                ]);

                app(AcceptTermsAtSignup::class)->handle($user, request()->ip());

                event(new Registered($user));
            }

            if ($user->isBanned()) {
                return $this->redirectBannedUser();
            }

            Auth::login($user, true);

            Log::info('Google OAuth: Usuario autenticado exitosamente', [
                'user_id' => $user->id,
            ]);

            return redirect()->intended(route('dashboard', absolute: false));
        } catch (\Exception $e) {
            Log::error('Google OAuth: Error en el callback', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return redirect()->route('login')->withErrors([
                'email' => 'No se pudo iniciar sesión con Google. Error: '.$e->getMessage(),
            ]);
        }
    }

    /**
     * Debug endpoint to check OAuth configuration.
     * Only available in local/development environment.
     */
    public function debugConfig()
    {
        if (! app()->environment(['local', 'development'])) {
            abort(404);
        }

        $config = [
            'app_env' => config('app.env'),
            'app_url' => config('app.url'),
            'google' => [
                'client_id' => config('services.google.client_id') ?
                    substr(config('services.google.client_id'), 0, 20).'...' :
                    '❌ NO CONFIGURADO',
                'client_secret' => config('services.google.client_secret') ?
                    '✓ Configurado ('.strlen(config('services.google.client_secret')).' caracteres)' :
                    '❌ NO CONFIGURADO',
                'redirect_uri' => config('services.google.redirect'),
                'full_redirect_url' => url(config('services.google.redirect')),
            ],
            'database_connection' => config('database.default'),
            'log_channel' => config('logging.default'),
            'socialite_installed' => class_exists(SocialiteServiceProvider::class) ? '✓' : '❌',
        ];

        return response()->json($config, 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Generate a unique username from the given name.
     */
    private function generateUniqueUsername(string $name): string
    {
        $baseUsername = Str::slug(Str::before($name, '@'));
        $username = $baseUsername;
        $counter = 1;

        while (User::where('username', $username)->exists()) {
            $username = $baseUsername.'-'.$counter;
            $counter++;
        }

        return $username;
    }

    private function redirectBannedUser(): RedirectResponse
    {
        return redirect()->route('login')->withErrors([
            'email' => 'Tu cuenta fue bloqueada y ya no puede interactuar con la plataforma.',
        ]);
    }

    /**
     * A new account is checked by email and social id; an existing account
     * only when it is about to link a social id it did not have. A banned
     * account already found is left to redirectBannedUser().
     */
    private function isBlockedByBanList(?User $user, ?string $googleId, ?string $email): bool
    {
        $banList = app(BanList::class);

        if ($user === null) {
            return $banList->blocks(BannedIdentifierType::Google, $googleId) || $banList->blocks(BannedIdentifierType::Email, $email);
        }

        return empty($user->google_id) && $banList->blocks(BannedIdentifierType::Google, $googleId);
    }

    private function redirectBlockedSignup(string $provider, ?string $email): RedirectResponse
    {
        app(BanList::class)->reportBlockedAttempt($provider, $email, request()->ip());

        return redirect()->route('login')->withErrors(['email' => NotBannedEmail::MESSAGE]);
    }
}
