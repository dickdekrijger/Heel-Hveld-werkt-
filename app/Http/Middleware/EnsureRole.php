<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(in_array('employer', $roles, true) ? route('employer.login') : route('login'));
        }

        if (! in_array($user->role->value, $roles, true) && ! $user->isAdmin()) {
            return redirect($user->homeRoute())
                ->with('status', 'Dat deel van de site is niet voor jouw account bedoeld.');
        }

        if ($user->isEmployer() && in_array('employer', $roles, true) && ! $user->company) {
            abort(403, 'Je account is niet gekoppeld aan een bedrijf.');
        }

        return $next($request);
    }
}
