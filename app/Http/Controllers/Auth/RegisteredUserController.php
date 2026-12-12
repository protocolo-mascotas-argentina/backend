<?php

namespace App\Http\Controllers\Auth;

use App\Actions\AcceptTermsAtSignup;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Rules\NotBannedEmail;
use App\Services\Auth\PublishingIntent;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(Request $request, PublishingIntent $publishingIntent): View
    {
        return view('auth.register', [
            'publishingAction' => $publishingIntent->describe($request->session()->get('url.intended')),
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request, AcceptTermsAtSignup $acceptTerms): RedirectResponse
    {
        $request->validate([
            'g-recaptcha-response' => config('recaptcha.enabled') ? 'required|captcha' : '',
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class, new NotBannedEmail('registro')],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'username' => $this->generateUniqueUsername(),
        ]);

        $acceptTerms->handle($user, $request->ip());

        event(new Registered($user));

        Auth::login($user);

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    /**
     * Generate a unique "usuario###" username
     */
    private function generateUniqueUsername(string $name = 'usuario'): string
    {
        $base = Str::slug($name);

        do {
            $username = $base.rand(10, 9999);
        } while (User::where('username', $username)->exists());

        return $username;
    }
}
