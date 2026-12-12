<?php

namespace App\Http\Controllers\LocalNetwork;

use App\Actions\AcceptTermsAtSignup;
use App\Http\Controllers\Controller;
use App\Http\Requests\LocalNetwork\JoinLocalNetworkRequest;
use App\Models\LocalNetwork;
use App\Models\User;
use App\Services\LocalNetwork\JoinNetwork;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * The open door of a network, the link people pass around on WhatsApp. A
 * stranger joins with a name and an email: the account is created on the spot
 * and the usual verification email turns the membership active.
 */
class JoinLocalNetworkController extends Controller
{
    public function show(Request $request, LocalNetwork $localNetwork): View|RedirectResponse
    {
        abort_unless($localNetwork->isJoinable(), Response::HTTP_NOT_FOUND);

        if ($localNetwork->memberFor($request->user()) !== null) {
            return redirect()->route('local-network.show', $localNetwork);
        }

        $referralCode = $request->query('ref');
        $referrer = is_string($referralCode)
            ? $localNetwork->members()->with('user')->where('referral_code', $referralCode)->first()
            : null;

        return view('local-network.join', [
            'network' => $localNetwork,
            'referrerFirstName' => $referrer === null ? null : (Str::before(trim((string) $referrer->user?->name), ' ') ?: 'Un vecino'),
            'referralCode' => $referrer?->referral_code,
            'cases' => $localNetwork->pets()->latest('local_network_cases.created_at')->take(3)->get(),
        ]);
    }

    public function store(JoinLocalNetworkRequest $request, LocalNetwork $localNetwork, JoinNetwork $joiner): RedirectResponse
    {
        abort_unless($localNetwork->isJoinable(), Response::HTTP_NOT_FOUND);

        $user = $request->user();
        $referralCode = $request->input('ref');

        if ($user === null) {
            $email = Str::lower($request->input('email'));

            if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                $request->session()->put('url.intended', $localNetwork->joinUrl().($referralCode ? '?ref='.urlencode($referralCode) : ''));

                return redirect()
                    ->route('login')
                    ->with('status', 'Ya tenés una cuenta con ese email. Iniciá sesión y te sumamos a la red.');
            }

            $user = User::query()->create([
                'name' => $request->input('name'),
                'email' => $email,
                'password' => Hash::make(Str::random(40)),
                'username' => $this->uniqueUsername(),
            ]);

            app(AcceptTermsAtSignup::class)->handle($user, $request->ip());

            event(new Registered($user));

            Auth::login($user);
        }

        $member = $joiner->handle($localNetwork, $user, $referralCode);

        return redirect()
            ->route('local-network.show', $localNetwork)
            ->with('local_network_joined', true)
            ->with('success', $member->isActive()
                ? '¡Te sumaste a la red! Acá tenés tu primera misión.'
                : '¡Te sumaste a la red! Te mandamos un email: confirmalo para poder marcar misiones como hechas.');
    }

    public function leave(Request $request, LocalNetwork $localNetwork): RedirectResponse
    {
        $member = $localNetwork->memberFor($request->user());

        if ($member !== null) {
            $member->delete();

            activity()
                ->performedOn($localNetwork)
                ->causedBy($request->user())
                ->log('salió de una Red Local');
        }

        return redirect()
            ->route('local-network.show', $localNetwork)
            ->with('success', 'Saliste de la red. No vas a recibir más invitaciones a esta red.');
    }

    private function uniqueUsername(): string
    {
        do {
            $username = 'vecino'.random_int(10, 999999);
        } while (User::query()->where('username', $username)->exists());

        return $username;
    }
}
