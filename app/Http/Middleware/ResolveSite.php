<?php

namespace App\Http\Middleware;

use App\Models\Site;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/** Bepaalt aan de hand van het domein welke "Heel … Werkt"-site getoond wordt. */
class ResolveSite
{
    public function handle(Request $request, Closure $next): Response
    {
        $site = Site::forHost($request->getHost()) ?? Site::default();

        app()->instance('site', $site);
        View::share('site', $site);

        return $next($request);
    }
}
