<?php

namespace App\Http\Middleware;

use App\Models\User;
use Cache;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;

class UserLastSeen
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check()) {
            $activityDuration = 5;
            $user = auth()->user();

            if ($user instanceof User) {
                $userId = $user->id;
                if (is_null($user->last_seen) || $user->last_seen->diffInMinutes() > $activityDuration) {
                    $expiresAt = Carbon::now()->addMinutes($activityDuration);
                    Cache::put('user-is-online-'.$userId, true, $expiresAt);
                    $user->last_seen = Carbon::now();
                    $user->save();
                }
            }
        }

        return $next($request);
    }
}
