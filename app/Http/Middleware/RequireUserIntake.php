<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Intake\IntakeGate;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends accounts that never posted to "contanos sobre vos" before they browse
 * on, then back to the page they wanted. Only page views are walled: forms,
 * XHR and the routes below always go through, so nobody is stopped while
 * posting a case, paying, reading messages or leaving.
 */
class RequireUserIntake
{
    /**
     * Route name patterns that are never walled.
     *
     * @var list<string>
     */
    public const array EXEMPT_ROUTES = [
        'intake.*', 'family.*', 'pet.family.*',
        'lost-*', 'found-*', 'seen-*',
        'quick-sighting.*', 'quick-post.*', 'submissions.*', 'form-photos.*', 'credential.report-lost',
        'inbox.*', 'notifications.*',
        'pet.completion.*',
        'profile.*', 'logout', 'login', 'register', 'password.*', 'verification.*', 'auth.*',
        'admin.impersonate.*', 'terms', 'terms.*', 'privacy', 'privacy.*',
        'newsletter.*', 'meidam.*', 'store.calcos.print*', 'store.calcos.difusion*', 'calcos.verify*',
        'reputation.*', 'extension.*', 'agent-files.*', 'sitemap', 'mobile-app.*',
    ];

    /**
     * Once an account is known to have posted it stays that way, so the
     * session remembers it instead of asking the database on every page.
     */
    private const string POSTED_SESSION_KEY = 'intake.has_posted';

    /**
     * Until when an account that only reported sightings is left alone, so the
     * lookups run once a session rather than on every page.
     */
    private const string QUIET_UNTIL_SESSION_KEY = 'intake.quiet_until';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->isWallable($request)) {
            return $next($request);
        }

        $user = Auth::guard('web')->user();

        if (! $user instanceof User || $request->session()->get(self::POSTED_SESSION_KEY)) {
            return $next($request);
        }

        if ($request->session()->get(self::QUIET_UNTIL_SESSION_KEY, 0) > now()->getTimestamp()) {
            return $next($request);
        }

        $gate = app(IntakeGate::class);

        if (! $gate->isDue($user)) {
            return $next($request);
        }

        if ($gate->hasPosted($user)) {
            $request->session()->put(self::POSTED_SESSION_KEY, true);

            return $next($request);
        }

        $sightingGraceEndsAt = $gate->sightingGraceEndsAt($user);

        if ($sightingGraceEndsAt !== null) {
            $request->session()->put(self::QUIET_UNTIL_SESSION_KEY, $sightingGraceEndsAt->getTimestamp());

            return $next($request);
        }

        if (! $gate->isPending($user)) {
            return $next($request);
        }

        return redirect()->guest(route('intake.show'));
    }

    private function isWallable(Request $request): bool
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || $request->ajax() || ! $request->hasSession()) {
            return false;
        }

        if ($request->session()->has('impersonate') || $request->is('api/*')) {
            return false;
        }

        return ! $request->routeIs(...self::EXEMPT_ROUTES);
    }
}
