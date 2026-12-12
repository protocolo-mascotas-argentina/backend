<?php

namespace App\Services\QuickPost;

use App\Actions\AcceptTermsAtSignup;
use App\Enums\FormFunnelStage;
use App\Http\Requests\QuickPostRequest;
use App\Listeners\ClaimQuickPostDraft;
use App\Models\PostDraft;
use App\Models\User;
use App\Services\Forms\FormFunnel;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The account a guest gets from the quick form itself, without leaving it:
 * the e-mail and password log into the account that has that e-mail, or
 * create one. Logging in fires Login, so {@see ClaimQuickPostDraft}
 * hands them the draft either way.
 *
 * Same guards as the login and register screens: wrong passwords are
 * throttled per e-mail and address, banned accounts never log in, banned
 * e-mails never sign up (the request checks that).
 */
class QuickPostAccount
{
    private const MAX_ATTEMPTS = 5;

    public function __construct(
        private AcceptTermsAtSignup $acceptTerms,
        private FormFunnel $funnel,
    ) {}

    /**
     * @throws ValidationException
     */
    public function signIn(QuickPostRequest $request, PostDraft $draft): User
    {
        $user = $request->createsAccount()
            ? $this->register($request, $draft)
            : $this->logIn($request);

        $request->session()->regenerate();

        return $user;
    }

    private function logIn(QuickPostRequest $request): User
    {
        $email = (string) $request->validated('account_email');
        $key = Str::transliterate($email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            event(new Lockout($request));

            throw ValidationException::withMessages([
                'account_password' => 'Probaste muchas veces. Esperá '.(int) ceil(RateLimiter::availableIn($key) / 60).' minutos o recuperá tu contraseña.',
            ]);
        }

        if (! Auth::attempt(['email' => $email, 'password' => (string) $request->validated('account_password'), 'banned_at' => null], remember: true)) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages([
                'account_password' => 'Ese e-mail ya tiene cuenta y la contraseña no coincide.',
            ]);
        }

        RateLimiter::clear($key);

        /** @var User */
        return Auth::user();
    }

    private function register(QuickPostRequest $request, PostDraft $draft): User
    {
        $user = User::query()->create([
            'name' => trim((string) $request->validated('account_name')),
            'email' => (string) $request->validated('account_email'),
            'password' => Hash::make((string) $request->validated('account_password')),
            'username' => $this->uniqueUsername(),
        ]);

        $this->acceptTerms->handle($user, $request->ip());

        event(new Registered($user));

        Auth::login($user, remember: true);

        $this->funnel->record($draft->event_id, FormFunnelStage::Registered);

        return $user;
    }

    private function uniqueUsername(): string
    {
        do {
            $username = 'usuario'.random_int(10, 999999);
        } while (User::query()->where('username', $username)->exists());

        return $username;
    }
}
