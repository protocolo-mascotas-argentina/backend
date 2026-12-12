<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;

/**
 * Laravel keys a plain `throttle:N,M` by user (or IP) alone, so every such
 * route shares one counter: the bell polling at 120/min used up the budget of
 * `throttle:6,1` on the email verification link. Here each route counts on
 * its own. Named limiters (`throttle:feed-api`) build their own keys and are
 * not affected.
 */
class ThrottleRequestsPerRoute extends ThrottleRequests
{
    /**
     * @param  Request  $request
     */
    protected function resolveRequestSignature($request): string
    {
        $route = $request->route();

        if ($route === null) {
            return parent::resolveRequestSignature($request);
        }

        $scope = implode('|', $route->methods()).' '.$route->getDomain().'/'.$route->uri();

        return sha1($scope.'|'.parent::resolveRequestSignature($request));
    }
}
