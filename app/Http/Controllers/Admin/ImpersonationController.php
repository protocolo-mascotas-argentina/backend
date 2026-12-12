<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ImpersonationController extends Controller
{
    public function start(Request $request, User $user): RedirectResponse
    {
        $this->authorize('impersonate users');

        $impersonator = Auth::user();

        if ($impersonator->id === $user->id) {
            return redirect()->back()->with('error', 'No puedes suplantarte a ti mismo.');
        }

        if ($user->hasRole('root')) {
            return redirect()->back()->with('error', 'No puedes suplantar a otro usuario root.');
        }

        // Prevent impersonating users with equal or higher privileges
        $roleHierarchy = ['root', 'admin', 'moderator', 'support', 'volunteer', 'pet-finder', 'pet-owner'];
        $impersonatorHighestRole = collect($roleHierarchy)->first(fn ($role) => $impersonator->hasRole($role));
        $targetHighestRole = collect($roleHierarchy)->first(fn ($role) => $user->hasRole($role));

        if ($impersonatorHighestRole && $targetHighestRole) {
            $impersonatorRank = array_search($impersonatorHighestRole, $roleHierarchy);
            $targetRank = array_search($targetHighestRole, $roleHierarchy);

            if ($targetRank !== false && $impersonatorRank !== false && $targetRank <= $impersonatorRank) {
                return redirect()->back()->with('error', 'No puedes suplantar a un usuario con rol igual o superior al tuyo.');
            }
        }

        session()->put('impersonate', [
            'impersonator_id' => $impersonator->id,
            'impersonated_id' => $user->id,
            'started_at' => now(),
        ]);

        Log::info('User impersonation started', [
            'impersonator_id' => $impersonator->id,
            'impersonator_name' => $impersonator->name,
            'impersonator_email' => $impersonator->email,
            'impersonated_id' => $user->id,
            'impersonated_name' => $user->name,
            'impersonated_email' => $user->email,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        Auth::login($user);

        return redirect()->route('dashboard')
            ->with('success', "Ahora estás suplantando a {$user->name}");
    }

    public function stop(Request $request): RedirectResponse
    {
        $impersonationData = session()->get('impersonate');

        if (! $impersonationData) {
            return redirect()->route('admin.dashboard')
                ->with('error', 'No estás suplantando a ningún usuario.');
        }

        $impersonator = User::find($impersonationData['impersonator_id']);
        $impersonated = User::find($impersonationData['impersonated_id']);

        if (! $impersonator) {
            session()->forget('impersonate');
            Auth::logout();

            return redirect()->route('login')
                ->with('error', 'El usuario original no existe.');
        }

        $duration = now()->diffInSeconds($impersonationData['started_at']);

        Log::info('User impersonation stopped', [
            'impersonator_id' => $impersonator->id,
            'impersonator_name' => $impersonator->name,
            'impersonator_email' => $impersonator->email,
            'impersonated_id' => $impersonated?->id,
            'impersonated_name' => $impersonated?->name,
            'impersonated_email' => $impersonated?->email,
            'duration_seconds' => $duration,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        session()->forget('impersonate');

        Auth::login($impersonator);

        return redirect()->route('admin.users.index')
            ->with('success', 'Has dejado de suplantar al usuario.');
    }
}
