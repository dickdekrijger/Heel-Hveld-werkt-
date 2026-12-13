<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\ResolveSite;
use App\Http\Middleware\ScopeToSite;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
            'site.scope' => ScopeToSite::class,
        ]);

        $middleware->web(append: [ResolveSite::class]);

        // De cookiekeuze en de Meta-cookies worden door JavaScript gezet en dus niet versleuteld.
        $middleware->encryptCookies(except: ['hhw_consent', '_fbp', '_fbc']);

        // Scope eerst, zodat route model binding al per site filtert.
        $middleware->prependToPriorityList(SubstituteBindings::class, ScopeToSite::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, ResolveSite::class);

        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('werkgevers*')
            ? route('employer.login')
            : route('login'));

        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->homeRoute() ?? '/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
