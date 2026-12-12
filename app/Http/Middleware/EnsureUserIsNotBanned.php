<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsNotBanned
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user() ?? Auth::guard('sanctum')->user();

        if ($user instanceof User && $user->isBanned()) {
            if (Auth::guard('web')->check()) {
                Auth::guard('web')->logout();

                if ($request->hasSession()) {
                    $request->session()->forget('impersonate');
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Tu cuenta fue bloqueada y ya no puede interactuar con la plataforma.',
                ], 403);
            }

            return redirect()->route('login')->withErrors([
                'email' => 'Tu cuenta fue bloqueada y ya no puede interactuar con la plataforma.',
            ]);
        }

        return $next($request);
    }
}
