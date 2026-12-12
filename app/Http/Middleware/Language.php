<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\App;

class Language
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        setlocale(LC_ALL, config('app.locale'));

        App::setLocale(config('app.locale'));

        return $next($request);
    }
}
