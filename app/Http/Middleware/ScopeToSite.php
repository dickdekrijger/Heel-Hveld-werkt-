<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Publieke pagina's tonen alleen bedrijven, vacatures enz. van de huidige site. */
class ScopeToSite
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->instance('site.scoping', true);

        return $next($request);
    }
}
